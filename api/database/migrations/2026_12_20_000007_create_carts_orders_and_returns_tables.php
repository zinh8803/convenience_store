<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')
                ->nullable()
                ->constrained('customers')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('guest_token_hash', 255)->nullable()->unique();
            $table->foreignId('branch_id')
                ->constrained('branches')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('status', 40);
            $table->dateTime('expires_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['customer_id', 'status']);
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')
                ->constrained('carts')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('variant_id')
                ->constrained('product_variants')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->decimal('quantity', 18, 3);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['cart_id', 'variant_id']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 50)->unique();
            $table->foreignId('branch_id')
                ->constrained('branches')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('customer_id')
                ->nullable()
                ->constrained('customers')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('channel', 40);
            $table->string('fulfillment_type', 40);
            $table->string('status', 40);
            $table->string('currency', 3);
            $table->bigInteger('subtotal');
            $table->bigInteger('discount_total');
            $table->bigInteger('tax_total');
            $table->bigInteger('shipping_fee');
            $table->bigInteger('grand_total');
            $table->dateTime('placed_at', 6);
            $table->dateTime('cancelled_at', 6)->nullable();
            $table->string('cancel_reason', 255)->nullable();
            $table->foreignId('pos_terminal_id')
                ->nullable()
                ->constrained('pos_terminals')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('cashier_shift_id')
                ->nullable()
                ->constrained('cashier_shifts')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->char('client_order_id', 36)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['pos_terminal_id', 'client_order_id'], 'uq_orders_terminal_client_order');
            $table->index(['branch_id', 'status', 'placed_at'], 'ix_orders_branch_status_placed');
            $table->index(['customer_id', 'placed_at'], 'ix_orders_customer_placed');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                ->index()
                ->constrained('orders')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('variant_id')
                ->index()
                ->constrained('product_variants')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('sku_snapshot', 80);
            $table->string('name_snapshot', 180);
            $table->string('unit_snapshot', 80);
            $table->decimal('quantity', 18, 3);
            $table->bigInteger('unit_price');
            $table->bigInteger('discount_amount');
            $table->bigInteger('tax_amount');
            $table->bigInteger('line_total');
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });

        Schema::create('order_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                ->constrained('orders')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('type', 40);
            $table->string('recipient_name', 120);
            $table->string('phone', 32);
            $table->json('address_snapshot');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['order_id', 'type']);
        });

        Schema::create('order_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                ->constrained('orders')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->foreignId('changed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('reason', 255)->nullable();
            $table->dateTime('occurred_at', 6);
            $table->dateTime('created_at', 6);

            $table->index(['order_id', 'occurred_at', 'id'], 'ix_order_status_hist_order_occ_id');
        });

        Schema::create('returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_number', 50)->unique();
            $table->foreignId('order_id')
                ->constrained('orders')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('receiving_branch_id')
                ->constrained('branches')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('status', 40);
            $table->string('reason', 255);
            $table->foreignId('requested_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('received_at', 6)->nullable();
            $table->foreignId('replacement_order_id')
                ->nullable()
                ->constrained('orders')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['order_id', 'status']);
        });

        Schema::create('return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('return_id')
                ->constrained('returns')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('order_item_id')
                ->constrained('order_items')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->decimal('quantity', 18, 3);
            $table->string('condition', 40);
            $table->string('disposition', 40);
            $table->bigInteger('approved_refund_amount');
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['return_id', 'order_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_items');
        Schema::dropIfExists('returns');
        Schema::dropIfExists('order_status_history');
        Schema::dropIfExists('order_addresses');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
    }
};
