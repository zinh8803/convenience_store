<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pos_terminals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')
                ->constrained('branches')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('code', 40);
            $table->string('name', 120);
            $table->string('device_identifier', 190)->nullable();
            $table->string('status', 40);
            $table->dateTime('registered_at', 6);
            $table->dateTime('last_seen_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['branch_id', 'code']);
        });

        Schema::create('cashier_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pos_terminal_id')
                ->constrained('pos_terminals')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('cashier_branch_user_id')
                ->constrained('branch_users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('status', 40);
            $table->bigInteger('opening_cash');
            $table->bigInteger('expected_closing_cash')->nullable();
            $table->bigInteger('actual_closing_cash')->nullable();
            $table->bigInteger('difference_amount')->nullable();
            $table->dateTime('opened_at', 6);
            $table->dateTime('closed_at', 6)->nullable();
            $table->foreignId('closed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['pos_terminal_id', 'status']);
            $table->index(['cashier_branch_user_id', 'opened_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cashier_shifts');
        Schema::dropIfExists('pos_terminals');
    }
};
