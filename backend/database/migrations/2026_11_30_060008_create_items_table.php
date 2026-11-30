<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')
                ->constrained('categories')
                ->restrictOnDelete();
            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();
            $table->string('sku', 60)->unique();
            $table->string('name', 180);
            $table->string('tracking_mode', 20);
            $table->unsignedInteger('min_stock')->default(0);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('tracking_mode');
            $table->index('name');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE items ADD CONSTRAINT chk_items_tracking_mode CHECK (tracking_mode IN ('SERIALIZED', 'QUANTITY'))"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
