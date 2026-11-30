<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('item_id')
                ->constrained('items')
                ->restrictOnDelete();
            $table->foreignId('from_location_id')
                ->nullable()
                ->constrained('locations')
                ->restrictOnDelete();
            $table->foreignId('to_location_id')
                ->nullable()
                ->constrained('locations')
                ->restrictOnDelete();
            $table->foreignId('employee_id')
                ->nullable()
                ->constrained('employees')
                ->restrictOnDelete();
            $table->foreignId('department_id')
                ->nullable()
                ->constrained('departments')
                ->restrictOnDelete();
            $table->foreignId('performed_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('movement_type', 20);
            $table->integer('quantity');
            $table->string('reference_no', 80)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('moved_at');
            $table->timestamp('created_at')->nullable();

            $table->index(['item_id', 'moved_at']);
            $table->index('movement_type');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE stock_movements ADD CONSTRAINT chk_stock_movements_type CHECK (movement_type IN ('RECEIPT', 'ISSUE', 'TRANSFER', 'ADJUSTMENT'))"
            );
            DB::statement(
                'ALTER TABLE stock_movements ADD CONSTRAINT chk_stock_movements_quantity CHECK (quantity <> 0)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
