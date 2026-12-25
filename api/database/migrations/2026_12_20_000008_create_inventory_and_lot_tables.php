<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')
                ->constrained('product_variants')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('lot_code', 80);
            $table->date('manufactured_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->string('status', 40);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['variant_id', 'lot_code']);
            $table->index(['expires_at', 'status']);
        });

        Schema::create('inventory_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_location_id')
                ->constrained('stock_locations')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('variant_id')
                ->constrained('product_variants')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->decimal('on_hand_qty', 18, 3);
            $table->decimal('reserved_qty', 18, 3);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['stock_location_id', 'variant_id']);
        });

        Schema::create('inventory_lot_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_balance_id')
                ->constrained('inventory_balances')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('lot_id')
                ->constrained('inventory_lots')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->decimal('on_hand_qty', 18, 3);
            $table->decimal('reserved_qty', 18, 3);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['inventory_balance_id', 'lot_id']);
        });

        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->foreignId('from_location_id')
                ->constrained('stock_locations')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('to_location_id')
                ->constrained('stock_locations')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('status', 40)->index();
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('dispatched_at', 6)->nullable();
            $table->dateTime('received_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });

        Schema::create('stock_transfer_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_transfer_id')
                ->index()
                ->constrained('stock_transfers')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('variant_id')
                ->constrained('product_variants')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('lot_id')
                ->nullable()
                ->constrained('inventory_lots')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->decimal('requested_qty', 18, 3);
            $table->decimal('dispatched_qty', 18, 3);
            $table->decimal('received_qty', 18, 3);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });

        Schema::create('inventory_documents', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('type', 40);
            $table->foreignId('branch_id')
                ->constrained('branches')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('supplier_id')
                ->nullable()
                ->constrained('suppliers')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('purchase_order_id')
                ->nullable()
                ->constrained('purchase_orders')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('stock_transfer_id')
                ->nullable()
                ->constrained('stock_transfers')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('return_id')
                ->nullable()
                ->constrained('returns')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('status', 40);
            $table->string('reason', 255)->nullable();
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('posted_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['branch_id', 'type', 'status']);
        });

        Schema::create('inventory_document_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_document_id')
                ->index()
                ->constrained('inventory_documents')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('stock_location_id')
                ->constrained('stock_locations')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('variant_id')
                ->constrained('product_variants')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('lot_id')
                ->nullable()
                ->constrained('inventory_lots')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->decimal('quantity', 18, 3);
            $table->decimal('unit_cost', 20, 6)->nullable();
            $table->foreignId('purchase_order_item_id')
                ->nullable()
                ->constrained('purchase_order_items')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('stock_transfer_item_id')
                ->nullable()
                ->constrained('stock_transfer_items')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('return_item_id')
                ->nullable()
                ->constrained('return_items')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_balance_id')
                ->constrained('inventory_balances')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('lot_id')
                ->nullable()
                ->constrained('inventory_lots')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('document_item_id')
                ->nullable()
                ->constrained('inventory_document_items')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('order_item_id')
                ->nullable()
                ->constrained('order_items')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->decimal('quantity_delta', 18, 3);
            $table->string('movement_type', 40);
            $table->string('operation_key', 190)->unique();
            $table->dateTime('occurred_at', 6);
            $table->dateTime('created_at', 6);

            $table->index(['inventory_balance_id', 'occurred_at', 'id'], 'ix_inv_movements_balance_occurred_id');
        });

        Schema::create('stock_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')
                ->index()
                ->constrained('order_items')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('inventory_balance_id')
                ->constrained('inventory_balances')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('lot_id')
                ->nullable()
                ->constrained('inventory_lots')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->decimal('quantity', 18, 3);
            $table->string('status', 40);
            $table->dateTime('expires_at', 6);
            $table->dateTime('consumed_at', 6)->nullable();
            $table->dateTime('released_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['status', 'expires_at']);
        });

        Schema::create('stock_counts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_location_id')
                ->constrained('stock_locations')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('status', 40);
            $table->dateTime('started_at', 6);
            $table->dateTime('completed_at', 6)->nullable();
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('adjustment_document_id')
                ->nullable()
                ->constrained('inventory_documents')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['stock_location_id', 'status']);
        });

        Schema::create('stock_count_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_count_id')
                ->constrained('stock_counts')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('variant_id')
                ->constrained('product_variants')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('lot_id')
                ->nullable()
                ->constrained('inventory_lots')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->decimal('system_qty_snapshot', 18, 3);
            $table->decimal('counted_qty', 18, 3)->nullable();
            $table->dateTime('counted_at', 6)->nullable();
            $table->string('note', 255)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['stock_count_id', 'variant_id', 'lot_id'], 'ix_stock_count_items_count_var_lot');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_count_items');
        Schema::dropIfExists('stock_counts');
        Schema::dropIfExists('stock_reservations');
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('inventory_document_items');
        Schema::dropIfExists('inventory_documents');
        Schema::dropIfExists('stock_transfer_items');
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('inventory_lot_balances');
        Schema::dropIfExists('inventory_balances');
        Schema::dropIfExists('inventory_lots');
    }
};
