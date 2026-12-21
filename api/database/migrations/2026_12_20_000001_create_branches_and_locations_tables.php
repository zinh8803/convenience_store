<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 150);
            $table->string('phone', 32)->nullable();
            $table->string('address', 255);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('timezone', 64);
            $table->string('status', 40);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });

        Schema::create('branch_business_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')
                ->constrained('branches')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->integer('weekday');
            $table->time('opens_at');
            $table->time('closes_at');
            $table->boolean('closes_next_day');
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['branch_id', 'weekday', 'opens_at'], 'uq_branch_hours_branch_day_open');
        });

        Schema::create('branch_date_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')
                ->constrained('branches')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->date('date');
            $table->boolean('is_closed');
            $table->json('opening_windows_json')->nullable();
            $table->string('note', 255)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['branch_id', 'date']);
        });

        Schema::create('stock_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')
                ->constrained('branches')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('code', 40);
            $table->string('name', 150);
            $table->string('type', 40);
            $table->boolean('is_sellable');
            $table->string('status', 40);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['branch_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_locations');
        Schema::dropIfExists('branch_date_overrides');
        Schema::dropIfExists('branch_business_hours');
        Schema::dropIfExists('branches');
    }
};
