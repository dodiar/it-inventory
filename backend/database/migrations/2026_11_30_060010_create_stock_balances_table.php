<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_balances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('item_id')
                ->constrained('items')
                ->restrictOnDelete();
            $table->foreignId('location_id')
                ->constrained('locations')
                ->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(0);
            $table->timestamps();

            $table->unique(['item_id', 'location_id'], 'uq_stock_balances_item_location');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE stock_balances ADD CONSTRAINT chk_stock_balances_quantity CHECK (quantity >= 0)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_balances');
    }
};
