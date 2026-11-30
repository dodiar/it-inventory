<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('asset_id')
                ->constrained('assets')
                ->restrictOnDelete();
            $table->foreignId('from_location_id')
                ->nullable()
                ->constrained('locations')
                ->restrictOnDelete();
            $table->foreignId('to_location_id')
                ->constrained('locations')
                ->restrictOnDelete();
            $table->foreignId('moved_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestamp('moved_at');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['asset_id', 'moved_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_movements');
    }
};
