<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->nullable()
                ->unique()
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('customer_code', 40)->unique();
            $table->string('full_name', 120);
            $table->string('phone', 32)->nullable()->index();
            $table->string('email', 190)->nullable();
            $table->date('birthday')->nullable();
            $table->string('status', 40);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });

        Schema::create('customer_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')
                ->constrained('customers')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('recipient_name', 120);
            $table->string('phone', 32);
            $table->string('address_line', 255);
            $table->string('administrative_area', 255);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_default');
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['customer_id', 'is_default']);
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 120);
            $table->string('scope_type', 40);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100)->unique();
            $table->string('name', 150);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->foreignId('role_id')
                ->constrained('roles')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('permission_id')
                ->constrained('permissions')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->primary(['role_id', 'permission_id']);
        });

        Schema::create('user_global_roles', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('role_id')
                ->constrained('roles')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->primary(['user_id', 'role_id']);
        });

        Schema::create('branch_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')
                ->constrained('branches')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('employee_code', 40)->nullable();
            $table->string('status', 40);
            $table->dateTime('joined_at', 6);
            $table->dateTime('left_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['branch_id', 'user_id']);
        });

        Schema::create('branch_user_roles', function (Blueprint $table) {
            $table->foreignId('branch_user_id')
                ->constrained('branch_users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('role_id')
                ->constrained('roles')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->primary(['branch_user_id', 'role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_user_roles');
        Schema::dropIfExists('branch_users');
        Schema::dropIfExists('user_global_roles');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('customer_addresses');
        Schema::dropIfExists('customers');
    }
};
