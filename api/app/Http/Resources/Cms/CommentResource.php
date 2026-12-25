<?php

declare(strict_types=1);

namespace App\Http\Resources\Cms;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Comment
 */
class CommentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'post_id' => (string) $this->post_id,
            'parent_id' => $this->parent_id !== null ? (string) $this->parent_id : null,
            'content' => $this->content,
            'status' => $this->status,
            'author' => $this->whenLoaded('user', fn () => [
                'id' => (string) $this->user->id,
                'name' => $this->user->name,
            ]),
            'moderator' => $this->whenLoaded('moderator', fn () => $this->moderator ? [
                'id' => (string) $this->moderator->id,
                'name' => $this->moderator->name,
            ] : null),
            'moderated_at' => $this->moderated_at?->toIso8601String(),
            'replies' => self::collection($this->whenLoaded('replies')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
