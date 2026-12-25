<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auth_sessions', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 36)->unique();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('client_type', 40);
            $table->string('device_name', 150)->nullable();
            $table->string('device_identifier', 190)->nullable();
            $table->foreignId('pos_terminal_id')
                ->nullable()
                ->constrained('pos_terminals')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->dateTime('last_seen_at', 6);
            $table->dateTime('expires_at', 6);
            $table->dateTime('revoked_at', 6)->nullable();
            $table->string('revoked_reason', 190)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['user_id', 'revoked_at', 'expires_at'], 'ix_auth_sessions_user_revoked_expires');
        });

        Schema::create('refresh_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('auth_session_id')
                ->index()
                ->constrained('auth_sessions')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('token_hash', 255)->unique();
            $table->foreignId('parent_token_id')
                ->nullable()
                ->unique()
                ->constrained('refresh_tokens')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('expires_at', 6);
            $table->dateTime('used_at', 6)->nullable();
            $table->dateTime('revoked_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });

        Schema::create('account_challenges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('purpose', 40);
            $table->string('destination', 190);
            $table->string('secret_hash', 255);
            $table->dateTime('expires_at', 6);
            $table->dateTime('consumed_at', 6)->nullable();
            $table->integer('attempt_count');
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['destination', 'purpose', 'expires_at'], 'ix_challenges_dest_purpose_exp');
        });

        Schema::create('push_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('auth_session_id')
                ->constrained('auth_sessions')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('platform', 40);
            $table->string('provider', 40);
            $table->string('push_token', 512);
            $table->dateTime('last_seen_at', 6);
            $table->dateTime('disabled_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['provider', 'push_token']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_devices');
        Schema::dropIfExists('account_challenges');
        Schema::dropIfExists('refresh_tokens');
        Schema::dropIfExists('auth_sessions');
    }
};
