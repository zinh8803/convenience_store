<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('post_categories')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('name', 150);
            $table->string('slug', 190)->unique();
            $table->string('status', 40);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_category_id')
                ->nullable()
                ->constrained('post_categories')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('author_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('title', 255);
            $table->string('slug', 190)->unique();
            $table->text('excerpt')->nullable();
            $table->text('content');
            $table->string('cover_path', 512)->nullable();
            $table->string('status', 40);
            $table->dateTime('published_at', 6)->nullable();
            $table->string('seo_title', 255)->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['status', 'published_at']);
        });

        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')
                ->constrained('posts')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('comments')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->text('content');
            $table->string('status', 40);
            $table->foreignId('moderated_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('moderated_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['post_id', 'status', 'created_at']);
        });

        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('title', 180);
            $table->string('image_path', 512);
            $table->string('target_url', 512)->nullable();
            $table->string('placement', 60);
            $table->integer('sort_order');
            $table->dateTime('starts_at', 6)->nullable();
            $table->dateTime('ends_at', 6)->nullable();
            $table->string('status', 40);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->index(['placement', 'status', 'sort_order']);
        });

        Schema::create('content_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 190)->unique();
            $table->string('title', 255);
            $table->text('content');
            $table->string('status', 40);
            $table->dateTime('published_at', 6)->nullable();
            $table->foreignId('updated_by')
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_pages');
        Schema::dropIfExists('banners');
        Schema::dropIfExists('comments');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('post_categories');
    }
};
