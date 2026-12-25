<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Models\PostCategory;
use App\Repositories\Contracts\CmsRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PostCategoryService
{
    public function __construct(
        private readonly CmsRepositoryInterface $cms,
    ) {}

    public function listCategories(bool $onlyActive = false): Collection
    {
        return $this->cms->listPostCategories($onlyActive);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCategory(array $data): PostCategory
    {
        return $this->cms->createPostCategory([
            'parent_id' => $data['parent_id'] ?? null,
            'name' => $data['name'],
            'slug' => $data['slug'],
            'status' => $data['status'] ?? 'active',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCategory(int|string $id, array $data): PostCategory
    {
        if (! empty($data['parent_id'])) {
            $this->assertNoParentCycle((int) $id, (int) $data['parent_id']);
        }

        return $this->cms->updatePostCategory($id, $data);
    }

    public function deleteCategory(int|string $id): void
    {
        DB::transaction(function () use ($id) {
            $category = PostCategory::lockForUpdate()->findOrFail($id);
            if ($category->children()->exists() || $category->posts()->exists()) {
                throw ValidationException::withMessages(['category' => ['Chuyển bài viết và chuyên mục con sang mục khác trước khi xóa.']]);
            }
            $this->cms->deletePostCategory($id);
        });
    }

    private function assertNoParentCycle(int $categoryId, int $proposedParentId): void
    {
        if ($categoryId === $proposedParentId) {
            throw ValidationException::withMessages([
                'parent_id' => ['Danh mục tin tức không được chọn chính nó làm danh mục cha.'],
            ]);
        }

        $cursorId = $proposedParentId;
        $visited = [$categoryId];

        while ($cursorId !== null) {
            if (in_array($cursorId, $visited, true)) {
                throw ValidationException::withMessages([
                    'parent_id' => ['Phát hiện chu trình vòng lặp trong cây danh mục tin tức.'],
                ]);
            }
            $visited[] = $cursorId;
            $parent = PostCategory::query()->find($cursorId);
            $cursorId = $parent?->parent_id !== null ? (int) $parent->parent_id : null;
        }
    }
}
