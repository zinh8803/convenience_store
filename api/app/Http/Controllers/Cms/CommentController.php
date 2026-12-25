<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\ApiController;
use App\Http\Requests\Cms\ModerateCommentRequest;
use App\Http\Resources\Cms\CommentResource;
use App\Services\Cms\PostAndCommentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommentController extends ApiController
{
    public function __construct(
        private readonly PostAndCommentService $postService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->postService->paginateComments(
            $request->only(['post_id', 'status']),
            (int) $request->integer('per_page', 20)
        );

        return $this->paginated($paginator, CommentResource::class);
    }

    public function moderate(ModerateCommentRequest $request, string $id): JsonResponse
    {
        $comment = $this->postService->moderateComment(
            $id,
            (string) $request->validated('status'),
            $this->requireUserId($request)
        );

        return $this->ok(new CommentResource($comment));
    }
}
