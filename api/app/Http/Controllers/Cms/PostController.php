<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\ApiController;
use App\Http\Requests\Cms\PublishPostRequest;
use App\Http\Requests\Cms\StorePostRequest;
use App\Http\Requests\Cms\UpdatePostRequest;
use App\Http\Resources\Cms\PostResource;
use App\Services\Cms\PostAndCommentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostController extends ApiController
{
    public function __construct(
        private readonly PostAndCommentService $postService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->postService->paginateAdminPosts(
            $request->only(['status', 'post_category_id', 'q']),
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator, PostResource::class);
    }

    public function show(string $id): JsonResponse
    {
        return $this->ok(new PostResource($this->postService->getAdminPost($id)));
    }

    public function store(StorePostRequest $request): JsonResponse
    {
        $post = $this->postService->createPost($request->validated(), $this->requireUserId($request));

        return $this->created(new PostResource($post));
    }

    public function update(UpdatePostRequest $request, string $id): JsonResponse
    {
        $post = $this->postService->updatePost($id, $request->validated());

        return $this->ok(new PostResource($post));
    }

    public function publish(PublishPostRequest $request, string $id): JsonResponse
    {
        $post = $this->postService->publishPost(
            $id,
            $request->validated('published_at'),
            $this->requireUserId($request)
        );

        return $this->ok(new PostResource($post));
    }

    public function archive(Request $request, string $id): JsonResponse
    {
        $post = $this->postService->archivePost($id, $this->requireUserId($request));

        return $this->ok(new PostResource($post));
    }
}
