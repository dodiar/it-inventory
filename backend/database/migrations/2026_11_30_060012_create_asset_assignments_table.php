<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('asset_id')
                ->constrained('assets')
                ->restrictOnDelete();
            $table->foreignId('employee_id')
                ->constrained('employees')
                ->restrictOnDelete();
            $table->foreignId('location_id')
                ->nullable()
                ->constrained('locations')
                ->restrictOnDelete();
            $table->foreignId('assigned_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('returned_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestamp('assigned_at');
            $table->timestamp('returned_at')->nullable();
            $table->string('condition_on_assign', 20)->default('GOOD');
            $table->string('condition_on_return', 20)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('active_asset_id')
                ->nullable()
                ->virtualAs('CASE WHEN returned_at IS NULL THEN asset_id ELSE NULL END');
            $table->timestamps();

            $table->unique('active_asset_id', 'uq_asset_assignments_active_asset');
            $table->index(['asset_id', 'returned_at']);
            $table->index(['employee_id', 'returned_at']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE asset_assignments ADD CONSTRAINT chk_asset_assignments_dates CHECK (returned_at IS NULL OR returned_at >= assigned_at)'
            );
            DB::statement(
                "ALTER TABLE asset_assignments ADD CONSTRAINT chk_asset_assignments_cond_assign CHECK (condition_on_assign IN ('NEW', 'GOOD', 'FAIR', 'POOR', 'BROKEN'))"
            );
            DB::statement(
                "ALTER TABLE asset_assignments ADD CONSTRAINT chk_asset_assignments_cond_return CHECK (condition_on_return IS NULL OR condition_on_return IN ('NEW', 'GOOD', 'FAIR', 'POOR', 'BROKEN'))"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_assignments');
    }
};
