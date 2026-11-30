<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_retirements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('asset_id')
                ->unique()
                ->constrained('assets')
                ->restrictOnDelete();
            $table->foreignId('retired_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('reason', 180);
            $table->string('disposal_method', 40);
            $table->decimal('salvage_value', 15, 2)->nullable();
            $table->timestamp('retired_at');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE asset_retirements ADD CONSTRAINT chk_asset_retirements_method CHECK (disposal_method IN ('SCRAP', 'DONATED', 'SOLD', 'LOST', 'STOLEN', 'OTHER'))"
            );
            DB::statement(
                'ALTER TABLE asset_retirements ADD CONSTRAINT chk_asset_retirements_salvage CHECK (salvage_value IS NULL OR salvage_value >= 0)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_retirements');
    }
};
