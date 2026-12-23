<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Banner;
use App\Models\Comment;
use App\Models\ContentPage;
use App\Models\Post;
use App\Models\PostCategory;
use App\Repositories\Contracts\CmsRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class CmsRepository extends BaseRepository implements CmsRepositoryInterface
{
    public function __construct(Post $model)
    {
        parent::__construct($model);
    }

    public function listPostCategories(bool $onlyActive = false): Collection
    {
        return PostCategory::query()
            ->with('children')
            ->when($onlyActive, fn ($q) => $q->where('status', 'active'))
            ->orderBy('name')
            ->get();
    }

    public function createPostCategory(array $attributes): PostCategory
    {
        return PostCategory::query()->create($attributes);
    }

    public function updatePostCategory(int|string $id, array $attributes): PostCategory
    {
        $category = PostCategory::query()->findOrFail($id);
        $category->fill($attributes)->save();

        return $category->refresh();
    }

    public function deletePostCategory(int|string $id): bool
    {
        return (bool) PostCategory::query()->findOrFail($id)->delete();
    }

    public function paginatePosts(array $filters = [], int $perPage = 20, bool $publicOnly = false): LengthAwarePaginator
    {
        $query = $this->query()->with(['category', 'author']);

        if ($publicOnly) {
            $query->with(['comments' => fn ($q) => $q->where('status', 'approved')->whereNull('parent_id')
                ->with(['user', 'replies' => fn ($r) => $r->where('status', 'approved')->with('user')])]);
            $query->where('status', 'published')
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now());
        } elseif (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['post_category_id'])) {
            $query->where('post_category_id', (int) $filters['post_category_id']);
        }

        if (! empty($filters['q'])) {
            $term = (string) $filters['q'];
            $query->where(fn ($sub) => $sub->where('title', 'like', "%{$term}%")
                ->orWhere('slug', 'like', "%{$term}%"));
        }

        return $query->orderByDesc('published_at')->latest('id')->paginate($perPage);
    }

    public function findPublishedPostBySlug(string $slug): ?Post
    {
        return $this->query()
            ->with([
                'category',
                'author',
                'comments' => fn ($q) => $q->with(['user', 'replies' => fn ($rq) => $rq->where('status', 'approved')->with('user')])
                    ->whereNull('parent_id')
                    ->where('status', 'approved')
                    ->orderBy('created_at'),
            ])
            ->where('slug', $slug)
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->first();
    }

    public function paginateComments(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return Comment::query()
            ->with(['post', 'user', 'moderator', 'parent'])
            ->when(! empty($filters['post_id']), fn ($q) => $q->where('post_id', (int) $filters['post_id']))
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->latest('created_at')
            ->paginate($perPage);
    }

    public function createComment(array $attributes): Comment
    {
        return Comment::query()->create($attributes);
    }

    public function findCommentOrFail(int|string $id): Comment
    {
        return Comment::query()->with(['post', 'user', 'moderator'])->findOrFail($id);
    }

    public function updateComment(Comment $comment, array $attributes): Comment
    {
        $comment->fill($attributes)->save();

        return $comment->refresh();
    }

    public function listBanners(?string $placement = null, bool $publicOnly = false): Collection
    {
        $now = now();

        return Banner::query()
            ->when($placement !== null, fn ($q) => $q->where('placement', $placement))
            ->when($publicOnly, function ($q) use ($now) {
                $q->where('status', 'active')
                    ->where(fn ($sub) => $sub->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
                    ->where(fn ($sub) => $sub->whereNull('ends_at')->orWhere('ends_at', '>', $now));
            })
            ->orderBy('placement')
            ->orderBy('sort_order')
            ->get();
    }

    public function createBanner(array $attributes): Banner
    {
        return Banner::query()->create($attributes);
    }

    public function updateBanner(int|string $id, array $attributes): Banner
    {
        $banner = Banner::query()->findOrFail($id);
        $banner->fill($attributes)->save();

        return $banner->refresh();
    }

    public function deleteBanner(int|string $id): bool
    {
        return (bool) Banner::query()->findOrFail($id)->delete();
    }

    public function paginateContentPages(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return ContentPage::query()
            ->with('updater')
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['q']), function ($q) use ($filters) {
                $term = (string) $filters['q'];
                $q->where(fn ($sub) => $sub->where('title', 'like', "%{$term}%")
                    ->orWhere('slug', 'like', "%{$term}%"));
            })
            ->latest('id')
            ->paginate($perPage);
    }

    public function findPublishedContentPageBySlug(string $slug): ?ContentPage
    {
        return ContentPage::query()
            ->where('slug', $slug)
            ->where('status', 'published')
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->first();
    }

    public function createContentPage(array $attributes): ContentPage
    {
        return ContentPage::query()->create($attributes);
    }

    public function updateContentPage(int|string $id, array $attributes): ContentPage
    {
        $page = ContentPage::query()->findOrFail($id);
        $page->fill($attributes)->save();

        return $page->refresh();
    }
}
