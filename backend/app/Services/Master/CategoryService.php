<?php

namespace App\Services\Master;

use App\Exceptions\BusinessConflictException;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CategoryService extends BaseMasterService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Category
    {
        return DB::transaction(function () use ($data, $actor): Category {
            $category = Category::create($data);
            $this->audit('CREATE', $category, $actor, after: $category->toArray());

            return $category->load('parent');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Category $category, array $data, User $actor): Category
    {
        return DB::transaction(function () use ($category, $data, $actor): Category {
            $locked = Category::query()->whereKey($category->id)->lockForUpdate()->firstOrFail();

            if (array_key_exists('parent_id', $data)) {
                $parentId = $data['parent_id'] !== null ? (int) $data['parent_id'] : null;
                $this->ensureNoHierarchyCycle(Category::class, $locked->id, $parentId);
            }

            $before = $locked->toArray();
            $locked->update($data);
            $this->audit('UPDATE', $locked, $actor, before: $before, after: $locked->toArray());

            return $locked->load('parent');
        });
    }

    public function trash(Category $category, User $actor): void
    {
        DB::transaction(function () use ($category, $actor): void {
            $locked = Category::query()->whereKey($category->id)->lockForUpdate()->firstOrFail();

            if ($locked->children()->exists() || $locked->items()->exists()) {
                throw new BusinessConflictException('Kategori masih memiliki sub-kategori atau item aktif.');
            }

            $before = $locked->toArray();
            $locked->delete();
            $this->audit('SOFT_DELETE', $locked, $actor, before: $before);
        });
    }

    public function restore(int $id, User $actor): Category
    {
        return DB::transaction(function () use ($id, $actor): Category {
            $category = Category::onlyTrashed()->whereKey($id)->lockForUpdate()->firstOrFail();

            if ($category->parent_id !== null && ! Category::query()->whereKey($category->parent_id)->exists()) {
                throw new BusinessConflictException('Parent kategori masih berada di Trash.');
            }

            $category->restore();
            $this->audit('RESTORE', $category, $actor, after: $category->toArray());

            return $category->load('parent');
        });
    }
}
