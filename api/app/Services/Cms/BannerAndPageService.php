<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Models\Banner;
use App\Models\ContentPage;
use App\Repositories\Contracts\CatalogRepositoryInterface;
use App\Repositories\Contracts\CmsRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class BannerAndPageService
{
    public function __construct(
        private readonly CmsRepositoryInterface $cms,
        private readonly CatalogRepositoryInterface $catalog,
    ) {}

    /**
     * @return array{banners: Collection, latest_posts: Collection, categories: Collection}
     */
    public function getHomeContent(?string $placement = null): array
    {
        $banners = $this->cms->listBanners($placement, true);
        $latestPosts = $this->cms->paginatePosts([], 6, true)->getCollection();
        $categories = $this->catalog->listCategories(true);

        return [
            'banners' => $banners,
            'latest_posts' => $latestPosts,
            'categories' => $categories,
        ];
    }

    public function listAdminBanners(?string $placement = null): Collection
    {
        return $this->cms->listBanners($placement, false);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createBanner(array $data): Banner
    {
        return $this->cms->createBanner([
            'title' => $data['title'],
            'image_path' => $data['image_path'],
            'target_url' => $data['target_url'] ?? null,
            'placement' => $data['placement'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'status' => $data['status'] ?? 'active',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateBanner(int|string $bannerId, array $data): Banner
    {
        return $this->cms->updateBanner($bannerId, $data);
    }

    public function deleteBanner(int|string $bannerId): void
    {
        $this->cms->deleteBanner($bannerId);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateContentPages(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->cms->paginateContentPages($filters, $perPage);
    }

    public function getPublishedContentPage(string $slug): ContentPage
    {
        $page = $this->cms->findPublishedContentPageBySlug($slug);

        if ($page === null) {
            throw (new ModelNotFoundException())->setModel(ContentPage::class, [$slug]);
        }

        return $page;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createContentPage(array $data, int $updatedBy): ContentPage
    {
        $status = (string) ($data['status'] ?? 'draft');

        return $this->cms->createContentPage([
            'slug' => $data['slug'],
            'title' => $data['title'],
            'content' => $data['content'],
            'status' => $status,
            'published_at' => $data['published_at'] ?? ($status === 'published' ? now() : null),
            'updated_by' => $updatedBy,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateContentPage(int|string $pageId, array $data, int $updatedBy): ContentPage
    {
        $data['updated_by'] = $updatedBy;

        return $this->cms->updateContentPage($pageId, $data);
    }
}
