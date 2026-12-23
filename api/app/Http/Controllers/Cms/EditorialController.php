<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\ApiController;
use App\Http\Resources\Cms\PostResource;
use App\Services\Cms\PostAndCommentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EditorialController extends ApiController
{
    public function revisions(string $id): JsonResponse
    {
        return $this->ok(DB::table('post_revisions')->where('post_id', $id)->latest('id')->get()
            ->map(fn ($r) => ['id' => (string) $r->id, 'created_at' => $r->created_at, 'title' => json_decode($r->snapshot)->title]));
    }

    public function restore(string $id, string $revision, PostAndCommentService $posts): JsonResponse
    {
        $row = DB::table('post_revisions')->where('post_id', $id)->where('id', $revision)->firstOrFail();
        $data = json_decode($row->snapshot, true, flags: JSON_THROW_ON_ERROR);
        $data['status'] = 'draft';
        $data['published_at'] = null;

        return $this->ok(new PostResource($posts->updatePost($id, $data)));
    }

    public function report(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $comment = DB::table('comments')->where('status', 'approved')->where('id', $id)->firstOrFail();
        if ($comment->parent_id !== null) {
            abort_unless(DB::table('comments')->where('id', $comment->parent_id)->where('post_id', $comment->post_id)->where('status', 'approved')->exists(), 404);
        }
        abort_unless(DB::table('posts')->where('id', $comment->post_id)->where('status', 'published')->where('published_at', '<=', now())->exists(), 404);
        DB::table('comment_reports')->updateOrInsert(['user_id' => $this->requireUserId($request), 'comment_id' => $id],
            ['reason' => $data['reason'], 'created_at' => now(), 'updated_at' => now(), 'resolved_at' => null]);

        return $this->ok(['id' => $id]);
    }

    public function reports(): JsonResponse
    {
        return $this->ok(DB::table('comment_reports as r')->join('comments as c', 'c.id', '=', 'r.comment_id')
            ->whereNull('r.resolved_at')->get(['r.id', 'r.reason', 'r.comment_id', 'c.content']));
    }

    public function resolve(string $id): JsonResponse
    {
        abort_unless(DB::table('comment_reports')->where('id', $id)->whereNull('resolved_at')->update(['resolved_at' => now()]), 404);

        return $this->ok(['id' => $id]);
    }
}
