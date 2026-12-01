<?php

declare(strict_types=1);

namespace App\Http\Resources\Panel\V1;

use App\Models\LevelContent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A figure of the content catalog, with its YouTube link and its own MP4 (never the object key).
 *
 * @mixin LevelContent
 */
class LevelContentResource extends JsonResource
{
    /**
     * @return array{id: int, level_id: int, name: string, description: string|null, sort_order: int, video_url: string|null, video_file: array<string, mixed>}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'level_id' => (int) $this->level_id,
            'name' => $this->name,
            'description' => $this->description,
            'sort_order' => (int) $this->sort_order,
            'video_url' => $this->video_url,
            'video_file' => $this->video_file,
        ];
    }
}
