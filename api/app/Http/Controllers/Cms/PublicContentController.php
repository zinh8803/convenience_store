<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\ApiController;
use App\Http\Requests\Cms\SubmitCommentRequest;
use App\Http\Resources\Cms\CommentResource;
use App\Http\Resources\Cms\ContentPageResource;
use App\Http\Resources\Cms\HomeContentResource;
use App\Http\Resources\Cms\PostCategoryResource;
use App\Http\Resources\Cms\PostResource;
use App\Services\Cms\BannerAndPageService;
use App\Services\Cms\PostAndCommentService;
use App\Services\Cms\PostCategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicContentController extends ApiController
{
    public function __construct(
        private readonly BannerAndPageService $bannerAndPageService,
        private readonly PostAndCommentService $postService,
        private readonly PostCategoryService $categoryService,
    ) {}

    public function home(Request $request): JsonResponse
    {
        $placement = $request->filled('placement') ? (string) $request->input('placement') : null;
        $homeData = $this->bannerAndPageService->getHomeContent($placement);

        $branch = $request->integer('branch_id');
        $homeData['banners'] = $homeData['banners']->filter(fn ($banner) => $banner->branch_id === null || (int) $banner->branch_id === $branch)->values();

        return $this->ok(new HomeContentResource($homeData));
    }

    public function categories(): JsonResponse
    {
        $categories = $this->categoryService->listCategories(true);

        return $this->ok(PostCategoryResource::collection($categories));
    }

    public function posts(Request $request): JsonResponse
    {
        $paginator = $this->postService->paginatePublicPosts(
            $request->only(['post_category_id', 'q']),
            (int) $request->integer('per_page', 12)
        );

        return $this->paginated($paginator, PostResource::class);
    }

    public function postBySlug(string $slug): JsonResponse
    {
        $post = $this->postService->getPublishedPostBySlug($slug);

        return $this->ok(new PostResource($post));
    }

    public function submitComment(SubmitCommentRequest $request, string $id): JsonResponse
    {
        $comment = $this->postService->submitComment(
            $id,
            $this->requireUserId($request),
            $request->validated()
        );

        return $this->created(new CommentResource($comment));
    }

    public function pageBySlug(string $slug): JsonResponse
    {
        $page = $this->bannerAndPageService->getPublishedContentPage($slug);

        return $this->ok(new ContentPageResource($page));
    }
}
