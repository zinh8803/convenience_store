<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\ApiController;
use App\Http\Requests\Cms\StoreBannerRequest;
use App\Http\Requests\Cms\UpdateBannerRequest;
use App\Http\Resources\Cms\BannerResource;
use App\Services\Cms\BannerAndPageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class BannerController extends ApiController
{
    public function __construct(
        private readonly BannerAndPageService $bannerService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $placement = $request->filled('placement') ? (string) $request->input('placement') : null;
        $banners = $this->bannerService->listAdminBanners($placement);

        return $this->ok(BannerResource::collection($banners));
    }

    public function store(StoreBannerRequest $request): JsonResponse
    {
        $banner = $this->bannerService->createBanner($request->validated());

        return $this->created(new BannerResource($banner));
    }

    public function update(UpdateBannerRequest $request, string $id): JsonResponse
    {
        $banner = $this->bannerService->updateBanner($id, $request->validated());

        return $this->ok(new BannerResource($banner));
    }

    public function destroy(string $id): Response
    {
        $this->bannerService->deleteBanner($id);

        return $this->noContent();
    }
}
