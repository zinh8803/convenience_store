<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                ->unique()
                ->constrained('orders')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('status', 40);
            $table->dateTime('scheduled_at', 6)->nullable();
            $table->dateTime('picked_up_at', 6)->nullable();
            $table->dateTime('delivered_at', 6)->nullable();
            $table->dateTime('failed_at', 6)->nullable();
            $table->string('failure_reason', 255)->nullable();
            $table->bigInteger('cod_expected_amount');
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['status', 'scheduled_at']);
        });

        Schema::create('delivery_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')
                ->constrained('deliveries')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('branch_user_id')
                ->constrained('branch_users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('assigned_by')
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('assigned_at', 6);
            $table->dateTime('accepted_at', 6)->nullable();
            $table->dateTime('ended_at', 6)->nullable();
            $table->string('end_reason', 190)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['delivery_id', 'ended_at']);
            $table->index(['branch_user_id', 'ended_at']);
        });

        Schema::create('delivery_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')
                ->constrained('deliveries')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('assignment_id')
                ->nullable()
                ->constrained('delivery_assignments')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('event_type', 60);
            $table->foreignId('actor_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('occurred_at', 6);
            $table->string('note', 255)->nullable();
            $table->string('proof_path', 512)->nullable();
            $table->string('operation_key', 190)->unique();
            $table->dateTime('created_at', 6);

            $table->index(['delivery_id', 'occurred_at']);
        });

        Schema::create('cod_collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')
                ->constrained('deliveries')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('payment_id')
                ->unique()
                ->constrained('payments')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('collector_branch_user_id')
                ->constrained('branch_users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->bigInteger('amount');
            $table->dateTime('collected_at', 6);
            $table->string('status', 40);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['collector_branch_user_id', 'collected_at'], 'ix_cod_collections_collector_collected');
        });

        Schema::create('cod_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')
                ->constrained('branches')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('shipper_branch_user_id')
                ->constrained('branch_users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('status', 40);
            $table->bigInteger('expected_amount');
            $table->bigInteger('received_amount');
            $table->bigInteger('difference_amount');
            $table->foreignId('received_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('settled_at', 6)->nullable();
            $table->string('note', 255)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['branch_id', 'status', 'settled_at']);
        });

        Schema::create('cod_settlement_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cod_settlement_id')
                ->index()
                ->constrained('cod_settlements')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('cod_collection_id')
                ->unique()
                ->constrained('cod_collections')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->bigInteger('expected_amount');
            $table->bigInteger('allocated_received_amount');
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });

        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cashier_shift_id')
                ->constrained('cashier_shifts')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('type', 40);
            $table->bigInteger('amount_signed');
            $table->foreignId('payment_id')
                ->nullable()
                ->constrained('payments')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('refund_id')
                ->nullable()
                ->constrained('refunds')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('cod_settlement_id')
                ->nullable()
                ->constrained('cod_settlements')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('reason', 255)->nullable();
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('operation_key', 190)->unique();
            $table->dateTime('occurred_at', 6);
            $table->dateTime('created_at', 6);

            $table->index(['cashier_shift_id', 'occurred_at']);
        });

        Schema::create('receipt_print_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                ->constrained('orders')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('pos_terminal_id')
                ->constrained('pos_terminals')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('printed_by')
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('print_type', 40);
            $table->string('status', 40);
            $table->dateTime('attempted_at', 6);
            $table->string('error_message', 255)->nullable();
            $table->dateTime('created_at', 6);

            $table->index(['order_id', 'attempted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipt_print_logs');
        Schema::dropIfExists('cash_movements');
        Schema::dropIfExists('cod_settlement_items');
        Schema::dropIfExists('cod_settlements');
        Schema::dropIfExists('cod_collections');
        Schema::dropIfExists('delivery_events');
        Schema::dropIfExists('delivery_assignments');
        Schema::dropIfExists('deliveries');
    }
};
