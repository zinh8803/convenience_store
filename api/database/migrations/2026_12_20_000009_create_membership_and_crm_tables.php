<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_tiers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 80);
            $table->integer('rank')->unique();
            $table->bigInteger('minimum_qualified_spend');
            $table->string('status', 40);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });

        Schema::create('customer_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')
                ->unique()
                ->constrained('customers')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('membership_tier_id')
                ->constrained('membership_tiers')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->bigInteger('qualified_spend');
            $table->date('period_start');
            $table->date('period_end')->nullable();
            $table->dateTime('tier_expires_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });

        Schema::create('membership_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')
                ->constrained('customers')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('from_tier_id')
                ->nullable()
                ->constrained('membership_tiers')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('to_tier_id')
                ->constrained('membership_tiers')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('reason', 255);
            $table->dateTime('effective_at', 6);
            $table->dateTime('expires_at', 6)->nullable();
            $table->dateTime('created_at', 6);

            $table->index(['customer_id', 'effective_at']);
        });

        Schema::create('customer_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')
                ->constrained('customers')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('branch_id')
                ->nullable()
                ->constrained('branches')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('author_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->text('content');
            $table->string('visibility', 40);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['customer_id', 'created_at']);
        });

        Schema::create('customer_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('color', 7)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });

        Schema::create('customer_tag_assignments', function (Blueprint $table) {
            $table->foreignId('customer_id')
                ->constrained('customers')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('customer_tag_id')
                ->constrained('customer_tags')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->primary(['customer_id', 'customer_tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_tag_assignments');
        Schema::dropIfExists('customer_tags');
        Schema::dropIfExists('customer_notes');
        Schema::dropIfExists('membership_history');
        Schema::dropIfExists('customer_memberships');
        Schema::dropIfExists('membership_tiers');
    }
};
