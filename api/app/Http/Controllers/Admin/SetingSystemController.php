<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ApiController;
use App\Http\Requests\Admin\StoreSetingSystemRequest;
use App\Http\Resources\Admin\SetingSystemResource;
use App\Services\Admin\SetingSystemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SetingSystemController extends ApiController
{
    public function __construct(
        private readonly SetingSystemService $setingSystemService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $group = $request->filled('group') ? (string) $request->input('group') : null;
        $items = $this->setingSystemService->listAll($group);

        return $this->ok(SetingSystemResource::collection($items));
    }

    public function show(Request $request, string $key): JsonResponse
    {
        $default = $request->input('default');
        $value = $this->setingSystemService->get($key, $default, [
            'group' => $request->input('group', 'general'),
            'description' => $request->input('description'),
            'updated_by' => $this->optionalUserId($request),
        ]);

        return $this->ok([
            'key' => $key,
            'value' => $value,
        ]);
    }

    public function store(StoreSetingSystemRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $record = $this->setingSystemService->set(
            (string) $validated['key'],
            $validated['value'],
            $validated['group'] ?? 'general',
            $validated['description'] ?? null,
            $this->optionalUserId($request)
        );

        return $this->ok(new SetingSystemResource($record));
    }

    public function destroy(Request $request, string $key): Response
    {
        $this->setingSystemService->delete($key, $this->optionalUserId($request));

        return $this->noContent();
    }
}
