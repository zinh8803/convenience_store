<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\ApiController;
use App\Http\Requests\Cms\StoreContentPageRequest;
use App\Http\Requests\Cms\UpdateContentPageRequest;
use App\Http\Resources\Cms\ContentPageResource;
use App\Services\Cms\BannerAndPageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContentPageController extends ApiController
{
    public function __construct(
        private readonly BannerAndPageService $pageService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->pageService->paginateContentPages(
            $request->only(['status', 'q']),
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator, ContentPageResource::class);
    }

    public function store(StoreContentPageRequest $request): JsonResponse
    {
        $page = $this->pageService->createContentPage($request->validated(), $this->requireUserId($request));

        return $this->created(new ContentPageResource($page));
    }

    public function update(UpdateContentPageRequest $request, string $id): JsonResponse
    {
        $page = $this->pageService->updateContentPage($id, $request->validated(), $this->requireUserId($request));

        return $this->ok(new ContentPageResource($page));
    }
}
