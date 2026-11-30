<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('locations')
                ->nullOnDelete();
            $table->string('code', 40)->unique();
            $table->string('name', 150);
            $table->string('type', 30)->default('WAREHOUSE');
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('type');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE locations ADD CONSTRAINT chk_locations_type CHECK (type IN ('HEADQUARTERS', 'BRANCH', 'WAREHOUSE', 'ROOM', 'RACK'))"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
