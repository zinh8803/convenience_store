<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\ApiController;
use App\Http\Requests\Cms\StorePostCategoryRequest;
use App\Http\Requests\Cms\UpdatePostCategoryRequest;
use App\Http\Resources\Cms\PostCategoryResource;
use App\Services\Cms\PostCategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class PostCategoryController extends ApiController
{
    public function __construct(
        private readonly PostCategoryService $categoryService,
    ) {}

    public function index(): JsonResponse
    {
        return $this->ok(PostCategoryResource::collection($this->categoryService->listCategories(false)));
    }

    public function store(StorePostCategoryRequest $request): JsonResponse
    {
        $category = $this->categoryService->createCategory($request->validated());

        return $this->created(new PostCategoryResource($category));
    }

    public function update(UpdatePostCategoryRequest $request, string $id): JsonResponse
    {
        $category = $this->categoryService->updateCategory($id, $request->validated());

        return $this->ok(new PostCategoryResource($category));
    }

    public function destroy(string $id): Response
    {
        $this->categoryService->deleteCategory($id);

        return $this->noContent();
    }
}
