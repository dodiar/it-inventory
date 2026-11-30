<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('item_id')
                ->constrained('items')
                ->restrictOnDelete();
            $table->foreignId('location_id')
                ->constrained('locations')
                ->restrictOnDelete();
            $table->string('asset_tag', 60)->unique();
            $table->string('serial_number', 100)->nullable()->unique();
            $table->string('brand', 100)->nullable();
            $table->string('model', 100)->nullable();
            $table->string('condition', 20)->default('GOOD');
            $table->string('status', 20)->default('AVAILABLE');
            $table->date('purchase_date')->nullable();
            $table->decimal('purchase_price', 15, 2)->nullable();
            $table->date('warranty_until')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('condition');
            $table->index('purchase_date');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE assets ADD CONSTRAINT chk_assets_condition CHECK (`condition` IN ('NEW', 'GOOD', 'FAIR', 'POOR', 'BROKEN'))"
            );
            DB::statement(
                "ALTER TABLE assets ADD CONSTRAINT chk_assets_status CHECK (status IN ('AVAILABLE', 'ASSIGNED', 'MAINTENANCE', 'RETIRED'))"
            );
            DB::statement(
                'ALTER TABLE assets ADD CONSTRAINT chk_assets_purchase_price CHECK (purchase_price IS NULL OR purchase_price >= 0)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
