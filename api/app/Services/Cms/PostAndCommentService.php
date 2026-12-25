<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Models\Comment;
use App\Models\Post;
use App\Repositories\Contracts\CmsRepositoryInterface;
use App\Repositories\Contracts\InfrastructureRepositoryInterface;
use App\Services\ImageLibrary;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PostAndCommentService
{
    public function __construct(
        private readonly ImageLibrary $images,
        private readonly CmsRepositoryInterface $cms,
        private readonly InfrastructureRepositoryInterface $infrastructure,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginatePublicPosts(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        return $this->cms->paginatePosts($filters, $perPage, true);
    }

    public function getPublishedPostBySlug(string $slug): Post
    {
        $post = $this->cms->findPublishedPostBySlug($slug);

        if ($post === null) {
            throw (new ModelNotFoundException)->setModel(Post::class, [$slug]);
        }

        return $post;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateAdminPosts(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->cms->paginatePosts($filters, $perPage, false);
    }

    public function getAdminPost(int|string $postId): Post
    {
        /** @var Post $post */
        $post = $this->cms->findOrFail($postId, ['category', 'author', 'comments.user']);

        return $post;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createPost(array $data, int $authorId): Post
    {
        $status = (string) ($data['status'] ?? 'draft');
        $publishedAt = $data['published_at'] ?? ($status === 'published' ? now() : null);

        /** @var Post $post */
        $post = $this->images->saveContent($data, fn (array $fields) => $this->cms->create([
            'post_category_id' => $fields['post_category_id'] ?? null,
            'author_id' => $authorId,
            'featured_variant_ids' => $fields['featured_variant_ids'] ?? [],
            'title' => $fields['title'],
            'slug' => $fields['slug'],
            'excerpt' => $fields['excerpt'] ?? null,
            'content' => strip_tags((string) $fields['content'], '<p><br><strong><em><ul><ol><li><h2><h3><h4><blockquote><a>'),
            'status' => $status,
            'published_at' => $publishedAt,
            'seo_title' => $fields['seo_title'] ?? null,
            'seo_description' => $fields['seo_description'] ?? null,
        ]));

        return $post->load(['category', 'author']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updatePost(int|string $postId, array $data): Post
    {
        /** @var Post $post */
        return DB::transaction(function () use ($postId, $data) {
            $post = $this->cms->findOrFail($postId, [], true);
            $snapshot = $post->only(['featured_variant_ids', 'title', 'excerpt', 'content', 'post_category_id', 'seo_title', 'seo_description']);
            $snapshot['resource_id'] = $post->imageLink?->resource_id;
            DB::table('post_revisions')->insert(['post_id' => $postId, 'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);

            if (isset($data['status']) && $data['status'] !== 'published') {
                $data['published_at'] = null;
            }
            if (isset($data['content'])) {
                $data['content'] = strip_tags((string) $data['content'], '<p><br><strong><em><ul><ol><li><h2><h3><h4><blockquote><a>');
            }

            /** @var Post $updated */
            $updated = $this->images->saveContent($data, fn (array $fields) => $this->cms->update($post, $fields));

            return $updated->load(['category', 'author']);
        });
    }

    public function publishPost(int|string $postId, ?string $publishedAt, int $actorId): Post
    {
        return DB::transaction(function () use ($postId, $publishedAt, $actorId): Post {
            /** @var Post $post */
            $post = $this->cms->findOrFail($postId, [], true);

            /** @var Post $updated */
            $updated = $this->cms->update($post, [
                'status' => 'published',
                'published_at' => $publishedAt ?? now(),
            ]);

            $this->infrastructure->recordAudit([
                'actor_id' => $actorId,
                'branch_id' => null,
                'action' => 'post.published',
                'entity_type' => 'post',
                'entity_id' => (string) $updated->id,
                'before_json' => null,
                'after_json' => ['slug' => $updated->slug, 'published_at' => $updated->published_at],
                'occurred_at' => now(),
            ]);

            return $updated->load(['category', 'author']);
        });
    }

    public function archivePost(int|string $postId, int $actorId): Post
    {
        return DB::transaction(function () use ($postId, $actorId): Post {
            /** @var Post $post */
            $post = $this->cms->findOrFail($postId, [], true);

            /** @var Post $updated */
            $updated = $this->cms->update($post, ['status' => 'archived']);

            $this->infrastructure->recordAudit([
                'actor_id' => $actorId,
                'branch_id' => null,
                'action' => 'post.archived',
                'entity_type' => 'post',
                'entity_id' => (string) $updated->id,
                'before_json' => null,
                'after_json' => ['status' => 'archived'],
                'occurred_at' => now(),
            ]);

            return $updated->load(['category', 'author']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function submitComment(int|string $postId, int $userId, array $data): Comment
    {
        /** @var Post $post */
        $post = $this->cms->findOrFail($postId);

        if ($post->status !== 'published' || ($post->published_at !== null && $post->published_at->isFuture())) {
            throw ValidationException::withMessages([
                'post_id' => ['Không thể bình luận trên bài viết chưa công khai.'],
            ]);
        }

        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;
        if ($parentId !== null) {
            $parent = $this->cms->findCommentOrFail($parentId);
            if ((int) $parent->post_id !== (int) $post->id) {
                throw ValidationException::withMessages([
                    'parent_id' => ['Bình luận cha phải thuộc cùng một bài viết.'],
                ]);
            }
            if ($parent->status !== 'approved') {
                throw ValidationException::withMessages(['parent_id' => ['Bình luận cha chưa được duyệt hoặc đã bị ẩn.']]);
            }
            if ($parent->parent_id !== null) {
                throw ValidationException::withMessages([
                    'parent_id' => ['Chỉ hỗ trợ trả lời bình luận tối đa 1 cấp.'],
                ]);
            }
        }

        return $this->cms->createComment([
            'post_id' => $post->id,
            'user_id' => $userId,
            'parent_id' => $parentId,
            'content' => trim(strip_tags((string) $data['content'])),
            'status' => 'pending',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateComments(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->cms->paginateComments($filters, $perPage);
    }

    public function moderateComment(int|string $commentId, string $status, int $moderatorId): Comment
    {
        return DB::transaction(function () use ($commentId, $status, $moderatorId): Comment {
            $comment = $this->cms->findCommentOrFail($commentId);
            $updated = $this->cms->updateComment($comment, [
                'status' => $status,
                'moderated_by' => $moderatorId,
                'moderated_at' => now(),
            ]);

            $this->infrastructure->recordAudit([
                'actor_id' => $moderatorId,
                'branch_id' => null,
                'action' => 'comment.moderated',
                'entity_type' => 'comment',
                'entity_id' => (string) $updated->id,
                'before_json' => null,
                'after_json' => ['status' => $status],
                'occurred_at' => now(),
            ]);

            return $updated->load(['post', 'user', 'moderator']);
        });
    }
}
