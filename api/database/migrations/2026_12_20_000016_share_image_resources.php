<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resources', function (Blueprint $table) {
            $table->id();
            $table->string('file_path', 512);
            $table->char('path_hash', 64)->unique();
            $table->string('mime_type', 80)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->timestamps();
        });

        Schema::create('resource_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resource_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->cascadeOnDelete();
            $table->foreignId('post_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('banner_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->string('alt_text')->nullable();
            $table->integer('sort_order')->default(0);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
            $table->index(['product_id', 'sort_order']);
        });

        // Preserve old product image IDs before assigning IDs to CMS links.
        foreach (['product_images' => 'file_path', 'posts' => 'cover_path', 'banners' => 'image_path'] as $table => $column) {
            foreach (DB::table($table)->whereNotNull($column)->lazyById(500) as $row) {
                $hash = hash('sha256', $row->$column);
                $id = DB::table('resources')->where('path_hash', $hash)->value('id')
                    ?? DB::table('resources')->insertGetId([
                        'path_hash' => $hash, 'file_path' => $row->$column,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                $owner = match ($table) {
                    'product_images' => ['id' => $row->id, 'product_id' => $row->product_id,
                        'variant_id' => $row->variant_id, 'alt_text' => $row->alt_text, 'sort_order' => $row->sort_order],
                    'posts' => ['post_id' => $row->id],
                    'banners' => ['banner_id' => $row->id],
                };
                DB::table('resource_links')->insert($owner + [
                    'resource_id' => $id, 'created_at' => $row->created_at, 'updated_at' => $row->updated_at,
                ]);
            }
        }

        Schema::table('posts', fn (Blueprint $table) => $table->dropColumn('cover_path'));
        Schema::table('banners', fn (Blueprint $table) => $table->dropColumn('image_path'));
        Schema::drop('product_images');
    }

    public function down(): void
    {
        // MySQL DDL commits implicitly. Verify the static copies before changing any tables.
        $uploads = DB::table('resources')
            ->whereIn('id', DB::table('resource_links')->select('resource_id'))
            ->where('file_path', 'like', '/api/v1/images/%');
        foreach ($uploads->lazyById(500) as $upload) {
            $path = $this->legacyPath($upload->file_path);
            if ($path === $upload->file_path) {
                continue;
            }

            $target = public_path(ltrim($path, '/'));
            $source = Storage::disk('local')->path('images/'.basename($path));
            $hash = pathinfo($path, PATHINFO_FILENAME);
            if (is_file($target) && hash_file('sha256', $target) === $hash) {
                continue;
            }
            if (! is_file($source) || hash_file('sha256', $source) !== $hash) {
                throw new RuntimeException("Missing or corrupt upload: {$upload->file_path}");
            }
            File::ensureDirectoryExists(dirname($target));
            if (! File::copy($source, $target) || hash_file('sha256', $target) !== $hash) {
                throw new RuntimeException("Failed to export image: {$path}");
            }
        }

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->restrictOnDelete()->restrictOnUpdate();
            $table->string('file_path', 512);
            $table->string('alt_text')->nullable();
            $table->integer('sort_order');
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
            $table->index(['product_id', 'sort_order']);
        });
        Schema::table('posts', fn (Blueprint $table) => $table->string('cover_path', 512)->nullable());
        Schema::table('banners', fn (Blueprint $table) => $table->string('image_path', 512)->default(''));

        foreach (DB::table('resource_links as l')->join('resources as r', 'r.id', '=', 'l.resource_id')
            ->select('l.*', 'r.file_path')->lazyById(500, 'l.id', 'id') as $link) {
            $link->file_path = $this->legacyPath($link->file_path);
            if ($link->product_id !== null) {
                unset($link->resource_id, $link->post_id, $link->banner_id);
                DB::table('product_images')->insert((array) $link);
            } elseif ($link->post_id !== null) {
                DB::table('posts')->where('id', $link->post_id)->update(['cover_path' => $link->file_path]);
            } else {
                DB::table('banners')->where('id', $link->banner_id)->update(['image_path' => $link->file_path]);
            }
        }
        Schema::drop('resource_links');
        Schema::drop('resources');
    }

    private function legacyPath(string $path): string
    {
        return preg_match('~^/api/v1/images/([a-f0-9]{64}\.(?:jpg|jpeg|png|webp|gif))$~D', $path, $matches)
            ? '/catalog-images/'.$matches[1]
            : $path;
    }
};
