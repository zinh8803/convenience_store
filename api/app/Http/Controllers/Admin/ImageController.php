<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ApiController;
use App\Models\ImageResource;
use App\Models\ResourceLink;
use App\Services\Admin\CatalogManagementService;
use App\Services\ImageLibrary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ImageController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        return $this->paginated(ImageResource::withCount('links')->latest('id')
            ->paginate(max(1, min(100, $request->integer('per_page', 30)))));
    }

    public function store(Request $request, ImageLibrary $library): JsonResponse
    {
        $request->validate(['image' => ['required', 'image', 'mimes:jpeg,png,webp,gif', 'max:5120', 'dimensions:max_width=8192,max_height=8192']]);
        $image = $library->upload($request->file('image'));

        return $this->ok($image, $image->wasRecentlyCreated ? 201 : 200);
    }

    public function show(string $name): BinaryFileResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists('images/'.$name), 404);

        return response()->file($disk->path('images/'.$name), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }

    public function attach(Request $request, string $productId, CatalogManagementService $catalog): JsonResponse
    {
        $data = $request->validate([
            'resource_id' => ['required', 'integer', 'exists:resources,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
        ]);

        $link = $catalog->addImage($productId, $data);

        return $this->ok($link, $link->wasRecentlyCreated ? 201 : 200);
    }

    public function detach(string $productId, string $linkId): Response
    {
        ResourceLink::where('product_id', $productId)->findOrFail($linkId)->delete();

        return $this->noContent();
    }
}
