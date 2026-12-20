<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 190)->unique();
            $table->string('status', 40);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('categories')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('name', 150);
            $table->string('slug', 190)->unique();
            $table->integer('sort_order');
            $table->string('status', 40);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['parent_id', 'sort_order']);
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')
                ->nullable()
                ->constrained('brands')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('name', 180);
            $table->string('slug', 190)->unique();
            $table->text('description')->nullable();
            $table->string('status', 40);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });

        Schema::create('product_categories', function (Blueprint $table) {
            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('category_id')
                ->constrained('categories')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->primary(['product_id', 'category_id']);
        });

        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 80);
            $table->boolean('allows_fraction');
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')
                ->index()
                ->constrained('products')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('sku', 80)->unique();
            $table->string('name', 180);
            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->bigInteger('default_price');
            $table->boolean('track_lot');
            $table->boolean('track_expiry');
            $table->string('status', 40);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });

        Schema::create('product_barcodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')
                ->index()
                ->constrained('product_variants')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('barcode', 100)->unique();
            $table->boolean('is_primary');
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('variant_id')
                ->nullable()
                ->constrained('product_variants')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('file_path', 512);
            $table->string('alt_text', 255)->nullable();
            $table->integer('sort_order');
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['product_id', 'sort_order']);
        });

        Schema::create('branch_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')
                ->constrained('branches')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('variant_id')
                ->constrained('product_variants')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->boolean('is_active');
            $table->decimal('reorder_point', 18, 3)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['branch_id', 'variant_id']);
        });

        Schema::create('branch_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')
                ->constrained('branches')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('variant_id')
                ->constrained('product_variants')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->bigInteger('price');
            $table->dateTime('starts_at', 6);
            $table->dateTime('ends_at', 6)->nullable();
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['branch_id', 'variant_id', 'starts_at'], 'uq_branch_prices_branch_variant_start');
            $table->index(['branch_id', 'variant_id', 'ends_at'], 'ix_branch_prices_branch_variant_end');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_prices');
        Schema::dropIfExists('branch_products');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('product_barcodes');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('units');
        Schema::dropIfExists('product_categories');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('brands');
    }
};
