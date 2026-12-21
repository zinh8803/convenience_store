<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Banner;
use App\Models\ImageResource;
use App\Models\Post;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ImageLibrary
{
    public function upload(UploadedFile $file): ImageResource
    {
        $name = hash_file('sha256', $file->getRealPath()).'.'.$file->extension();
        $disk = Storage::disk('local');
        if (! $disk->exists('images/'.$name)) {
            abort_unless($disk->putFileAs('images', $file, $name), 500, 'Không lưu được ảnh.');
        }

        return ImageResource::forPath('/api/v1/images/'.$name, [
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
        ]);
    }

    /**
     * Persist CMS content and its single image atomically. Omission keeps the link;
     * an explicit null on a post removes it without deleting the shared file.
     *
     * @template T of Banner|Post
     *
     * @param  callable(array): T  $save
     * @return T
     */
    public function saveContent(array $data, callable $save): Banner|Post
    {
        return DB::transaction(function () use ($data, $save) {
            $change = array_intersect_key($data, array_flip(['resource_id', 'image_path', 'cover_path']));
            $owner = $save(array_diff_key($data, $change));
            if ($change) {
                $path = $change['image_path'] ?? $change['cover_path'] ?? null;
                $id = $change['resource_id'] ?? ($path !== null ? ImageResource::forPath($path)->id : null);
                if ($id === null) {
                    $owner->imageLink()->delete();
                } else {
                    $owner->imageLink()->updateOrCreate([], ['resource_id' => $id]);
                }
            }

            return $owner->load('imageLink');
        });
    }
}
