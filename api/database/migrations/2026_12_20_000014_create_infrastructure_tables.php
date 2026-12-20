<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('branch_id')
                ->nullable()
                ->constrained('branches')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('action', 100);
            $table->string('entity_type', 80);
            $table->string('entity_id', 80);
            $table->json('before_json')->nullable();
            $table->json('after_json')->nullable();
            $table->string('request_id', 100)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->dateTime('occurred_at', 6);
            $table->dateTime('created_at', 6);

            $table->index(['entity_type', 'entity_id', 'occurred_at'], 'ix_audit_logs_entity_occurred');
            $table->index(['actor_id', 'occurred_at']);
        });

        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 120)->unique();
            $table->json('value_json');
            $table->foreignId('updated_by')
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });

        Schema::create('branch_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')
                ->constrained('branches')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('key', 120);
            $table->json('value_json');
            $table->foreignId('updated_by')
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['branch_id', 'key']);
        });

        Schema::create('outbox_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_type', 100);
            $table->string('aggregate_type', 80);
            $table->string('aggregate_id', 80);
            $table->json('payload_json');
            $table->string('status', 40);
            $table->integer('attempts');
            $table->dateTime('available_at', 6);
            $table->dateTime('processed_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['status', 'available_at']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('type', 100);
            $table->string('title', 190);
            $table->json('data');
            $table->dateTime('read_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['user_id', 'read_at', 'created_at'], 'ix_notifications_user_read_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('outbox_events');
        Schema::dropIfExists('branch_settings');
        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('audit_logs');
    }
};
