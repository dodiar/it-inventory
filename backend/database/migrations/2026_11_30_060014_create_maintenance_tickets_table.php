<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_tickets', function (Blueprint $table): void {
            $table->id();
            $table->string('ticket_no', 50)->unique();
            $table->foreignId('asset_id')
                ->constrained('assets')
                ->restrictOnDelete();
            $table->foreignId('location_id')
                ->nullable()
                ->constrained('locations')
                ->restrictOnDelete();
            $table->foreignId('reported_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('assigned_to')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('priority', 20)->default('MEDIUM');
            $table->string('status', 20)->default('OPEN');
            $table->decimal('cost', 15, 2)->nullable();
            $table->timestamp('reported_at');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['asset_id', 'status']);
            $table->index('priority');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE maintenance_tickets ADD CONSTRAINT chk_maintenance_tickets_priority CHECK (priority IN ('LOW', 'MEDIUM', 'HIGH', 'CRITICAL'))"
            );
            DB::statement(
                "ALTER TABLE maintenance_tickets ADD CONSTRAINT chk_maintenance_tickets_status CHECK (status IN ('OPEN', 'IN_PROGRESS', 'RESOLVED', 'CLOSED', 'CANCELLED'))"
            );
            DB::statement(
                'ALTER TABLE maintenance_tickets ADD CONSTRAINT chk_maintenance_tickets_cost CHECK (cost IS NULL OR cost >= 0)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_tickets');
    }
};
