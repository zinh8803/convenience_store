<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 180);
            $table->string('type', 40);
            $table->string('discount_type', 40);
            $table->decimal('discount_value', 20, 6);
            $table->bigInteger('max_discount')->nullable();
            $table->bigInteger('min_order_amount')->nullable();
            $table->dateTime('starts_at', 6);
            $table->dateTime('ends_at', 6);
            $table->string('timezone', 64);
            $table->integer('priority');
            $table->string('stacking_group', 60)->nullable();
            $table->boolean('is_stackable');
            $table->string('status', 40);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['status', 'starts_at', 'ends_at']);
        });

        Schema::create('promotion_time_windows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_id')
                ->constrained('promotions')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->integer('weekday');
            $table->time('starts_at_local');
            $table->time('ends_at_local');
            $table->boolean('ends_next_day');
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['promotion_id', 'weekday', 'starts_at_local'], 'uq_promo_time_windows_promo_day_start');
        });

        Schema::create('promotion_branches', function (Blueprint $table) {
            $table->foreignId('promotion_id')
                ->constrained('promotions')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('branch_id')
                ->constrained('branches')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->primary(['promotion_id', 'branch_id']);
        });

        Schema::create('promotion_variants', function (Blueprint $table) {
            $table->foreignId('promotion_id')
                ->constrained('promotions')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('variant_id')
                ->constrained('product_variants')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->primary(['promotion_id', 'variant_id']);
        });

        Schema::create('promotion_categories', function (Blueprint $table) {
            $table->foreignId('promotion_id')
                ->constrained('promotions')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('category_id')
                ->constrained('categories')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->primary(['promotion_id', 'category_id']);
        });

        Schema::create('promotion_membership_tiers', function (Blueprint $table) {
            $table->foreignId('promotion_id')
                ->constrained('promotions')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('membership_tier_id')
                ->constrained('membership_tiers')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->primary(['promotion_id', 'membership_tier_id'], 'pk_promo_membership_tiers');
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_id')
                ->constrained('promotions')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('code', 60)->unique();
            $table->integer('usage_limit')->nullable();
            $table->integer('usage_limit_per_customer')->nullable();
            $table->dateTime('starts_at', 6)->nullable();
            $table->dateTime('ends_at', 6)->nullable();
            $table->string('status', 40);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });

        Schema::create('coupon_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')
                ->constrained('coupons')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('customer_id')
                ->nullable()
                ->constrained('customers')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('order_id')
                ->constrained('orders')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('status', 40);
            $table->bigInteger('discount_amount');
            $table->dateTime('reserved_until', 6)->nullable();
            $table->dateTime('redeemed_at', 6)->nullable();
            $table->dateTime('released_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['coupon_id', 'order_id']);
            $table->index(['coupon_id', 'customer_id', 'status'], 'ix_coupon_redemptions_coupon_cust_status');
        });

        Schema::create('order_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                ->index()
                ->constrained('orders')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('order_item_id')
                ->nullable()
                ->constrained('order_items')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('type', 40);
            $table->foreignId('promotion_id')
                ->nullable()
                ->constrained('promotions')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('coupon_id')
                ->nullable()
                ->constrained('coupons')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('label_snapshot', 190);
            $table->bigInteger('amount');
            $table->json('calculation_snapshot')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_adjustments');
        Schema::dropIfExists('coupon_redemptions');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('promotion_membership_tiers');
        Schema::dropIfExists('promotion_categories');
        Schema::dropIfExists('promotion_variants');
        Schema::dropIfExists('promotion_branches');
        Schema::dropIfExists('promotion_time_windows');
        Schema::dropIfExists('promotions');
    }
};
