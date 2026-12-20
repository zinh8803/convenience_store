<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Banner;
use App\Models\Comment;
use App\Models\ContentPage;
use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface CmsRepositoryInterface extends BaseRepositoryInterface
{
    public function listPostCategories(bool $onlyActive = false): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createPostCategory(array $attributes): PostCategory;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updatePostCategory(int|string $id, array $attributes): PostCategory;

    public function deletePostCategory(int|string $id): bool;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginatePosts(array $filters = [], int $perPage = 20, bool $publicOnly = false): LengthAwarePaginator;

    public function findPublishedPostBySlug(string $slug): ?Post;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateComments(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createComment(array $attributes): Comment;

    public function findCommentOrFail(int|string $id): Comment;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateComment(Comment $comment, array $attributes): Comment;

    public function listBanners(?string $placement = null, bool $publicOnly = false): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createBanner(array $attributes): Banner;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateBanner(int|string $id, array $attributes): Banner;

    public function deleteBanner(int|string $id): bool;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateContentPages(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function findPublishedContentPageBySlug(string $slug): ?ContentPage;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createContentPage(array $attributes): ContentPage;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateContentPage(int|string $id, array $attributes): ContentPage;
}
