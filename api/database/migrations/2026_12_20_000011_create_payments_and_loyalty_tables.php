<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                ->constrained('orders')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('method', 40);
            $table->string('provider', 60)->nullable();
            $table->string('merchant_account_ref', 100)->nullable();
            $table->string('provider_transaction_id', 190)->nullable();
            $table->string('status', 40);
            $table->bigInteger('amount');
            $table->string('currency', 3);
            $table->foreignId('received_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('cashier_shift_id')
                ->nullable()
                ->constrained('cashier_shifts')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('paid_at', 6)->nullable();
            $table->string('failure_code', 80)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(
                ['provider', 'merchant_account_ref', 'provider_transaction_id'],
                'uq_payments_provider_merchant_tx'
            );
            $table->index(['order_id', 'status']);
        });

        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')
                ->nullable()
                ->constrained('payments')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('provider', 60);
            $table->string('merchant_account_ref', 100);
            $table->string('provider_event_id', 190);
            $table->string('event_type', 80);
            $table->string('verification_status', 40);
            $table->string('processing_status', 40);
            $table->json('payload_redacted');
            $table->dateTime('received_at', 6);
            $table->dateTime('processed_at', 6)->nullable();
            $table->string('error_message', 255)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(
                ['provider', 'merchant_account_ref', 'provider_event_id'],
                'uq_payment_events_provider_merchant_evt'
            );
            $table->index(['processing_status', 'received_at']);
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')
                ->constrained('payments')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('return_id')
                ->nullable()
                ->constrained('returns')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->bigInteger('amount');
            $table->string('currency', 3);
            $table->string('status', 40);
            $table->string('reason', 255);
            $table->string('provider_refund_id', 190)->nullable();
            $table->foreignId('requested_by')
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('completed_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['payment_id', 'status']);
            $table->unique(['payment_id', 'provider_refund_id'], 'uq_refunds_payment_provider_ref');
        });

        Schema::create('idempotency_records', function (Blueprint $table) {
            $table->id();
            $table->string('scope_key', 120);
            $table->string('operation', 80);
            $table->string('idempotency_key', 120);
            $table->string('request_hash', 255);
            $table->string('status', 40);
            $table->integer('response_status')->nullable();
            $table->json('response_body')->nullable();
            $table->bigInteger('resource_id')->nullable();
            $table->dateTime('expires_at', 6)->index();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['scope_key', 'operation', 'idempotency_key'], 'uq_idempotency_scope_op_key');
        });

        Schema::create('loyalty_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')
                ->unique()
                ->constrained('customers')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->bigInteger('points_balance');
            $table->bigInteger('reserved_points');
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });

        Schema::create('loyalty_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loyalty_account_id')
                ->constrained('loyalty_accounts')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('order_id')
                ->nullable()
                ->constrained('orders')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('refund_id')
                ->nullable()
                ->constrained('refunds')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('type', 40);
            $table->bigInteger('points_delta');
            $table->string('operation_key', 190)->unique();
            $table->dateTime('occurred_at', 6);
            $table->dateTime('created_at', 6);

            $table->index(['loyalty_account_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_entries');
        Schema::dropIfExists('loyalty_accounts');
        Schema::dropIfExists('idempotency_records');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payment_events');
        Schema::dropIfExists('payments');
    }
};
