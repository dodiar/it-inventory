<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. users: add last_login_at
        Schema::table('users', function (Blueprint $table): void {
            $table->dateTime('last_login_at')->nullable()->after('is_active');
        });

        // 2. departments: remove parent_id not in v1.3 baseline
        Schema::table('departments', function (Blueprint $table): void {
            $table->dropForeign(['parent_id']);
            $table->dropColumn('parent_id');
        });

        // 3. employees: add home_location_id
        Schema::table('employees', function (Blueprint $table): void {
            $table->foreignId('home_location_id')
                ->nullable()
                ->after('department_id')
                ->constrained('locations')
                ->restrictOnDelete();
        });

        // 4. locations: rename type -> location_type, add is_stock_location
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE locations DROP CHECK chk_locations_type');
        }

        Schema::table('locations', function (Blueprint $table): void {
            $table->dropIndex('locations_type_index');
            $table->renameColumn('type', 'location_type');
        });

        Schema::table('locations', function (Blueprint $table): void {
            $table->string('location_type', 20)->default('WAREHOUSE')->change();
            $table->boolean('is_stock_location')->default(false)->after('location_type');
            $table->index('location_type');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE locations ADD CONSTRAINT chk_locations_type CHECK (location_type IN ('OFFICE', 'BUILDING', 'FLOOR', 'ROOM', 'WAREHOUSE'))"
            );
        }

        // 5. items: add brand and model
        Schema::table('items', function (Blueprint $table): void {
            $table->string('brand', 80)->nullable()->after('name');
            $table->string('model', 100)->nullable()->after('brand');
        });

        // 6. assets: align column names, FK, and constraints per v1.3 §09
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE assets DROP CHECK chk_assets_condition');
            DB::statement('ALTER TABLE assets DROP CHECK chk_assets_status');
            DB::statement('ALTER TABLE assets DROP CHECK chk_assets_purchase_price');
        }

        Schema::table('assets', function (Blueprint $table): void {
            $table->dropForeign(['location_id']);
            $table->dropUnique('assets_serial_number_unique');
            $table->dropIndex('assets_condition_index');
            $table->dropIndex('assets_purchase_date_index');

            $table->renameColumn('location_id', 'current_location_id');
            $table->renameColumn('condition', 'asset_condition');
            $table->renameColumn('purchase_date', 'acquisition_date');
            $table->renameColumn('purchase_price', 'acquisition_cost');
            $table->dropColumn(['brand', 'model']);
        });

        Schema::table('assets', function (Blueprint $table): void {
            $table->unsignedBigInteger('current_location_id')->nullable()->change();
            $table->foreign('current_location_id')->references('id')->on('locations')->restrictOnDelete();

            $table->foreignId('registered_by_user_id')
                ->after('current_location_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->decimal('acquisition_cost', 18, 2)->nullable()->change();
            $table->unique(['item_id', 'serial_number'], 'uq_assets_item_serial');
            $table->index(['current_location_id', 'status'], 'idx_assets_location_status');
            $table->index(['item_id', 'status'], 'idx_assets_item_status');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE assets ADD CONSTRAINT chk_assets_condition CHECK (asset_condition IN ('GOOD', 'FAIR', 'DAMAGED'))"
            );
            DB::statement(
                "ALTER TABLE assets ADD CONSTRAINT chk_assets_status CHECK (status IN ('AVAILABLE', 'IN_USE', 'MAINTENANCE', 'LOST', 'RETIRED'))"
            );
            DB::statement(
                'ALTER TABLE assets ADD CONSTRAINT chk_assets_acquisition_cost CHECK (acquisition_cost IS NULL OR acquisition_cost >= 0)'
            );
        }

        // 7. stock_balances: decimal(18,3) + min_quantity
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE stock_balances DROP CHECK chk_stock_balances_quantity');
        }

        Schema::table('stock_balances', function (Blueprint $table): void {
            $table->decimal('quantity', 18, 3)->default(0)->change();
            $table->decimal('min_quantity', 18, 3)->default(0)->after('quantity');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE stock_balances ADD CONSTRAINT chk_stock_balances_nonnegative CHECK (quantity >= 0 AND min_quantity >= 0)'
            );
        }

        // 8. stock_movements: movement_no, reversal_of_movement_id, occurred_at, created_by_user_id, drop department_id
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE stock_movements DROP CHECK chk_stock_movements_type');
            DB::statement('ALTER TABLE stock_movements DROP CHECK chk_stock_movements_quantity');
        }

        Schema::table('stock_movements', function (Blueprint $table): void {
            $table->dropForeign(['item_id']);
            $table->dropForeign(['department_id']);
            $table->dropForeign(['performed_by']);
            $table->dropIndex('stock_movements_item_id_moved_at_index');

            $table->dropColumn('department_id');
            $table->renameColumn('performed_by', 'created_by_user_id');
            $table->renameColumn('moved_at', 'occurred_at');
        });

        Schema::table('stock_movements', function (Blueprint $table): void {
            $table->string('movement_no', 50)->unique()->after('id');
            $table->foreign('item_id')->references('id')->on('items')->restrictOnDelete();
            $table->foreign('created_by_user_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreignId('reversal_of_movement_id')
                ->nullable()
                ->unique()
                ->after('created_by_user_id')
                ->constrained('stock_movements')
                ->restrictOnDelete();
            $table->decimal('quantity', 18, 3)->change();
            $table->string('reference_no', 100)->nullable()->change();
            $table->dateTime('occurred_at')->change();

            $table->index(['item_id', 'occurred_at'], 'idx_stock_movements_item_occurred');
            $table->index(['from_location_id', 'occurred_at'], 'idx_stock_movements_from_occurred');
            $table->index(['to_location_id', 'occurred_at'], 'idx_stock_movements_to_occurred');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE stock_movements ADD CONSTRAINT chk_stock_movements_type CHECK (movement_type IN ('RECEIVE', 'ISSUE', 'TRANSFER', 'RETURN', 'ADJUST_IN', 'ADJUST_OUT'))"
            );
            DB::statement(
                'ALTER TABLE stock_movements ADD CONSTRAINT chk_stock_movements_quantity CHECK (quantity > 0)'
            );
        }

        // 9. asset_assignments: align columns per v1.3 §12
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE asset_assignments DROP CHECK chk_asset_assignments_dates');
            DB::statement('ALTER TABLE asset_assignments DROP CHECK chk_asset_assignments_cond_assign');
            DB::statement('ALTER TABLE asset_assignments DROP CHECK chk_asset_assignments_cond_return');
        }

        Schema::table('asset_assignments', function (Blueprint $table): void {
            $table->dropForeign(['location_id']);
            $table->dropForeign(['assigned_by']);
            $table->dropForeign(['returned_by']);

            $table->dropColumn('location_id');
            $table->renameColumn('assigned_by', 'assigned_by_user_id');
            $table->renameColumn('returned_by', 'returned_by_user_id');
            $table->renameColumn('assigned_at', 'issued_at');
            $table->renameColumn('condition_on_assign', 'issue_condition');
            $table->renameColumn('condition_on_return', 'return_condition');
        });

        Schema::table('asset_assignments', function (Blueprint $table): void {
            $table->foreign('assigned_by_user_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('returned_by_user_id')->references('id')->on('users')->restrictOnDelete();
            $table->dateTime('issued_at')->change();
            $table->dateTime('returned_at')->nullable()->change();
            $table->string('handover_ref', 100)->nullable()->after('return_condition');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE asset_assignments ADD CONSTRAINT chk_asset_assignments_dates CHECK (returned_at IS NULL OR returned_at >= issued_at)'
            );
            DB::statement(
                "ALTER TABLE asset_assignments ADD CONSTRAINT chk_asset_assignments_cond_assign CHECK (issue_condition IN ('GOOD', 'FAIR', 'DAMAGED'))"
            );
            DB::statement(
                "ALTER TABLE asset_assignments ADD CONSTRAINT chk_asset_assignments_cond_return CHECK (return_condition IS NULL OR return_condition IN ('GOOD', 'FAIR', 'DAMAGED'))"
            );
        }

        // 10. asset_movements: align columns per v1.3 §13
        Schema::table('asset_movements', function (Blueprint $table): void {
            $table->dropForeign(['to_location_id']);
            $table->dropForeign(['moved_by']);
            $table->renameColumn('moved_by', 'created_by_user_id');
        });

        Schema::table('asset_movements', function (Blueprint $table): void {
            $table->foreignId('assignment_id')
                ->nullable()
                ->after('asset_id')
                ->constrained('asset_assignments')
                ->restrictOnDelete();
            $table->unsignedBigInteger('to_location_id')->nullable()->change();
            $table->foreign('to_location_id')->references('id')->on('locations')->restrictOnDelete();
            $table->foreign('created_by_user_id')->references('id')->on('users')->restrictOnDelete();
            $table->string('movement_type', 20)->after('created_by_user_id');
            $table->dateTime('moved_at')->change();
            $table->string('reference_no', 100)->nullable()->after('moved_at');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE asset_movements ADD CONSTRAINT chk_asset_movements_type CHECK (movement_type IN ('REGISTER', 'TRANSFER', 'ASSIGN', 'RETURN', 'MAINTENANCE_OUT', 'MAINTENANCE_IN', 'RETIRE'))"
            );
        }

        // 11. maintenance_tickets: align columns per v1.3 §14
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE maintenance_tickets DROP CHECK chk_maintenance_tickets_priority');
            DB::statement('ALTER TABLE maintenance_tickets DROP CHECK chk_maintenance_tickets_status');
            DB::statement('ALTER TABLE maintenance_tickets DROP CHECK chk_maintenance_tickets_cost');
        }

        Schema::table('maintenance_tickets', function (Blueprint $table): void {
            $table->dropForeign(['location_id']);
            $table->dropForeign(['reported_by']);
            $table->dropForeign(['assigned_to']);
            $table->dropIndex('maintenance_tickets_priority_index');

            $table->dropColumn(['location_id', 'title', 'description', 'priority']);
            $table->renameColumn('reported_by', 'reported_by_user_id');
            $table->renameColumn('assigned_to', 'handled_by_user_id');
        });

        Schema::table('maintenance_tickets', function (Blueprint $table): void {
            $table->foreign('reported_by_user_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('handled_by_user_id')->references('id')->on('users')->restrictOnDelete();
            $table->text('issue_description')->after('handled_by_user_id');
            $table->dateTime('reported_at')->change();
            $table->dateTime('started_at')->nullable()->after('reported_at');
            $table->dateTime('resolved_at')->nullable()->change();
            $table->decimal('cost', 18, 2)->default(0)->change();
            $table->text('resolution_note')->nullable()->after('cost');

            $table->index(['status', 'reported_at'], 'idx_maintenance_status_reported');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE maintenance_tickets ADD CONSTRAINT chk_maintenance_tickets_status CHECK (status IN ('OPEN', 'IN_PROGRESS', 'RESOLVED', 'CANCELLED'))"
            );
            DB::statement(
                'ALTER TABLE maintenance_tickets ADD CONSTRAINT chk_maintenance_tickets_cost CHECK (cost >= 0)'
            );
        }

        // 12. asset_retirements: align columns per v1.3 §15
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE asset_retirements DROP CHECK chk_asset_retirements_method');
            DB::statement('ALTER TABLE asset_retirements DROP CHECK chk_asset_retirements_salvage');
        }

        Schema::table('asset_retirements', function (Blueprint $table): void {
            $table->dropForeign(['retired_by']);
            $table->dropColumn('salvage_value');
            $table->renameColumn('retired_by', 'approved_by_user_id');
            $table->renameColumn('disposal_method', 'retirement_type');
            $table->renameColumn('retired_at', 'effective_at');
        });

        Schema::table('asset_retirements', function (Blueprint $table): void {
            $table->foreign('approved_by_user_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreignId('recorded_by_user_id')
                ->after('approved_by_user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('retirement_type', 20)->change();
            $table->text('reason')->change();
            $table->string('reference_no', 100)->nullable()->after('reason');
            $table->dateTime('effective_at')->change();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE asset_retirements ADD CONSTRAINT chk_asset_retirements_type CHECK (retirement_type IN ('DISPOSED', 'SCRAPPED', 'DONATED', 'LOST'))"
            );
        }

        // 13. audit_logs: align columns per v1.3 §16
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropForeign(['actor_id']);
            $table->dropIndex('audit_logs_auditable_type_auditable_id_index');
            $table->dropIndex('audit_logs_actor_id_created_at_index');
            $table->dropIndex('audit_logs_action_index');

            $table->dropColumn('user_agent');
            $table->renameColumn('actor_id', 'actor_user_id');
            $table->renameColumn('auditable_type', 'entity_type');
            $table->renameColumn('auditable_id', 'entity_id');
            $table->renameColumn('old_values', 'before_data');
            $table->renameColumn('new_values', 'after_data');
        });

        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->foreign('actor_user_id')->references('id')->on('users')->restrictOnDelete();
            $table->string('entity_type', 80)->change();
            $table->dateTime('created_at')->change();
            $table->index(['entity_type', 'entity_id', 'created_at'], 'idx_audit_logs_entity_created');
            $table->index(['actor_user_id', 'created_at'], 'idx_audit_logs_actor_created');
        });
    }

    public function down(): void
    {
        // Reverse 13. audit_logs
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropForeign(['actor_user_id']);
            $table->dropIndex('idx_audit_logs_entity_created');
            $table->dropIndex('idx_audit_logs_actor_created');

            $table->renameColumn('actor_user_id', 'actor_id');
            $table->renameColumn('entity_type', 'auditable_type');
            $table->renameColumn('entity_id', 'auditable_id');
            $table->renameColumn('before_data', 'old_values');
            $table->renameColumn('after_data', 'new_values');
        });

        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->string('auditable_type', 120)->change();
            $table->string('user_agent', 500)->nullable()->after('ip_address');
            $table->timestamp('created_at')->nullable()->change();
            $table->foreign('actor_id')->references('id')->on('users')->restrictOnDelete();
            $table->index(['auditable_type', 'auditable_id']);
            $table->index(['actor_id', 'created_at']);
            $table->index('action');
        });

        // Reverse 12. asset_retirements
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE asset_retirements DROP CHECK chk_asset_retirements_type');
        }

        Schema::table('asset_retirements', function (Blueprint $table): void {
            $table->dropForeign(['approved_by_user_id']);
            $table->dropForeign(['recorded_by_user_id']);
            $table->dropColumn(['recorded_by_user_id', 'reference_no']);
            $table->renameColumn('approved_by_user_id', 'retired_by');
            $table->renameColumn('retirement_type', 'disposal_method');
            $table->renameColumn('effective_at', 'retired_at');
        });

        Schema::table('asset_retirements', function (Blueprint $table): void {
            $table->foreign('retired_by')->references('id')->on('users')->restrictOnDelete();
            $table->string('disposal_method', 40)->change();
            $table->string('reason', 180)->change();
            $table->decimal('salvage_value', 15, 2)->nullable()->after('disposal_method');
            $table->timestamp('retired_at')->change();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE asset_retirements ADD CONSTRAINT chk_asset_retirements_method CHECK (disposal_method IN ('SCRAP', 'DONATED', 'SOLD', 'LOST', 'STOLEN', 'OTHER'))"
            );
            DB::statement(
                'ALTER TABLE asset_retirements ADD CONSTRAINT chk_asset_retirements_salvage CHECK (salvage_value IS NULL OR salvage_value >= 0)'
            );
        }

        // Reverse 11. maintenance_tickets
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE maintenance_tickets DROP CHECK chk_maintenance_tickets_status');
            DB::statement('ALTER TABLE maintenance_tickets DROP CHECK chk_maintenance_tickets_cost');
        }

        Schema::table('maintenance_tickets', function (Blueprint $table): void {
            $table->dropForeign(['reported_by_user_id']);
            $table->dropForeign(['handled_by_user_id']);
            $table->dropIndex('idx_maintenance_status_reported');
            $table->dropColumn(['issue_description', 'started_at', 'resolution_note']);
            $table->renameColumn('reported_by_user_id', 'reported_by');
            $table->renameColumn('handled_by_user_id', 'assigned_to');
        });

        Schema::table('maintenance_tickets', function (Blueprint $table): void {
            $table->foreignId('location_id')->nullable()->after('asset_id')->constrained('locations')->restrictOnDelete();
            $table->foreign('reported_by')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('assigned_to')->references('id')->on('users')->restrictOnDelete();
            $table->string('title', 180)->after('assigned_to');
            $table->text('description')->nullable()->after('title');
            $table->string('priority', 20)->default('MEDIUM')->after('description');
            $table->decimal('cost', 15, 2)->nullable()->change();
            $table->timestamp('reported_at')->change();
            $table->timestamp('resolved_at')->nullable()->change();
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

        // Reverse 10. asset_movements
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE asset_movements DROP CHECK chk_asset_movements_type');
        }

        Schema::table('asset_movements', function (Blueprint $table): void {
            $table->dropForeign(['assignment_id']);
            $table->dropForeign(['to_location_id']);
            $table->dropForeign(['created_by_user_id']);
            $table->dropColumn(['assignment_id', 'movement_type', 'reference_no']);
            $table->renameColumn('created_by_user_id', 'moved_by');
        });

        Schema::table('asset_movements', function (Blueprint $table): void {
            $table->unsignedBigInteger('to_location_id')->nullable(false)->change();
            $table->foreign('to_location_id')->references('id')->on('locations')->restrictOnDelete();
            $table->foreign('moved_by')->references('id')->on('users')->restrictOnDelete();
            $table->timestamp('moved_at')->change();
        });

        // Reverse 9. asset_assignments
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE asset_assignments DROP CHECK chk_asset_assignments_dates');
            DB::statement('ALTER TABLE asset_assignments DROP CHECK chk_asset_assignments_cond_assign');
            DB::statement('ALTER TABLE asset_assignments DROP CHECK chk_asset_assignments_cond_return');
        }

        Schema::table('asset_assignments', function (Blueprint $table): void {
            $table->dropForeign(['assigned_by_user_id']);
            $table->dropForeign(['returned_by_user_id']);
            $table->dropColumn('handover_ref');
            $table->renameColumn('assigned_by_user_id', 'assigned_by');
            $table->renameColumn('returned_by_user_id', 'returned_by');
            $table->renameColumn('issued_at', 'assigned_at');
            $table->renameColumn('issue_condition', 'condition_on_assign');
            $table->renameColumn('return_condition', 'condition_on_return');
        });

        Schema::table('asset_assignments', function (Blueprint $table): void {
            $table->foreignId('location_id')->nullable()->after('employee_id')->constrained('locations')->restrictOnDelete();
            $table->foreign('assigned_by')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('returned_by')->references('id')->on('users')->restrictOnDelete();
            $table->timestamp('assigned_at')->change();
            $table->timestamp('returned_at')->nullable()->change();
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

        // Reverse 8. stock_movements
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE stock_movements DROP CHECK chk_stock_movements_type');
            DB::statement('ALTER TABLE stock_movements DROP CHECK chk_stock_movements_quantity');
        }

        Schema::table('stock_movements', function (Blueprint $table): void {
            $table->dropForeign(['item_id']);
            $table->dropForeign(['from_location_id']);
            $table->dropForeign(['to_location_id']);
            $table->dropForeign(['created_by_user_id']);
            $table->dropForeign(['reversal_of_movement_id']);
            $table->dropIndex('idx_stock_movements_item_occurred');
            $table->dropIndex('idx_stock_movements_from_occurred');
            $table->dropIndex('idx_stock_movements_to_occurred');
            $table->dropUnique('stock_movements_movement_no_unique');
            $table->dropUnique('stock_movements_reversal_of_movement_id_unique');

            $table->dropColumn(['movement_no', 'reversal_of_movement_id']);
            $table->renameColumn('created_by_user_id', 'performed_by');
            $table->renameColumn('occurred_at', 'moved_at');
        });

        Schema::table('stock_movements', function (Blueprint $table): void {
            $table->foreignId('department_id')->nullable()->after('employee_id')->constrained('departments')->restrictOnDelete();
            $table->foreign('item_id')->references('id')->on('items')->restrictOnDelete();
            $table->foreign('from_location_id')->references('id')->on('locations')->restrictOnDelete();
            $table->foreign('to_location_id')->references('id')->on('locations')->restrictOnDelete();
            $table->foreign('performed_by')->references('id')->on('users')->restrictOnDelete();
            $table->integer('quantity')->change();
            $table->string('reference_no', 80)->nullable()->change();
            $table->timestamp('moved_at')->change();
            $table->index(['item_id', 'moved_at']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE stock_movements ADD CONSTRAINT chk_stock_movements_type CHECK (movement_type IN ('RECEIPT', 'ISSUE', 'TRANSFER', 'ADJUSTMENT'))"
            );
            DB::statement(
                'ALTER TABLE stock_movements ADD CONSTRAINT chk_stock_movements_quantity CHECK (quantity <> 0)'
            );
        }

        // Reverse 7. stock_balances
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE stock_balances DROP CHECK chk_stock_balances_nonnegative');
        }

        Schema::table('stock_balances', function (Blueprint $table): void {
            $table->dropColumn('min_quantity');
            $table->unsignedInteger('quantity')->default(0)->change();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE stock_balances ADD CONSTRAINT chk_stock_balances_quantity CHECK (quantity >= 0)'
            );
        }

        // Reverse 6. assets
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE assets DROP CHECK chk_assets_condition');
            DB::statement('ALTER TABLE assets DROP CHECK chk_assets_status');
            DB::statement('ALTER TABLE assets DROP CHECK chk_assets_acquisition_cost');
        }

        Schema::table('assets', function (Blueprint $table): void {
            $table->dropForeign(['item_id']);
            $table->dropForeign(['current_location_id']);
            $table->dropForeign(['registered_by_user_id']);
            $table->dropUnique('uq_assets_item_serial');
            $table->dropIndex('idx_assets_location_status');
            $table->dropIndex('idx_assets_item_status');
            $table->dropColumn('registered_by_user_id');

            $table->renameColumn('current_location_id', 'location_id');
            $table->renameColumn('asset_condition', 'condition');
            $table->renameColumn('acquisition_date', 'purchase_date');
            $table->renameColumn('acquisition_cost', 'purchase_price');
        });

        Schema::table('assets', function (Blueprint $table): void {
            $table->foreign('item_id')->references('id')->on('items')->restrictOnDelete();
            $table->unsignedBigInteger('location_id')->nullable(false)->change();
            $table->foreign('location_id')->references('id')->on('locations')->restrictOnDelete();
            $table->unique('serial_number');
            $table->string('brand', 100)->nullable()->after('serial_number');
            $table->string('model', 100)->nullable()->after('brand');
            $table->decimal('purchase_price', 15, 2)->nullable()->change();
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

        // Reverse 5. items
        Schema::table('items', function (Blueprint $table): void {
            $table->dropColumn(['brand', 'model']);
        });

        // Reverse 4. locations
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE locations DROP CHECK chk_locations_type');
        }

        Schema::table('locations', function (Blueprint $table): void {
            $table->dropIndex('locations_location_type_index');
            $table->dropColumn('is_stock_location');
            $table->renameColumn('location_type', 'type');
        });

        Schema::table('locations', function (Blueprint $table): void {
            $table->string('type', 30)->default('WAREHOUSE')->change();
            $table->index('type');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE locations ADD CONSTRAINT chk_locations_type CHECK (type IN ('HEADQUARTERS', 'BRANCH', 'WAREHOUSE', 'ROOM', 'RACK'))"
            );
        }

        // Reverse 3. employees
        Schema::table('employees', function (Blueprint $table): void {
            $table->dropForeign(['home_location_id']);
            $table->dropColumn('home_location_id');
        });

        // Reverse 2. departments
        Schema::table('departments', function (Blueprint $table): void {
            $table->foreignId('parent_id')->nullable()->after('id')->constrained('departments')->nullOnDelete();
        });

        // Reverse 1. users
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('last_login_at');
        });
    }
};
