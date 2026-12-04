<?php

declare(strict_types=1);

namespace App\Http\Resources\V1\Review;

use App\Models\LevelContent;
use App\Support\YouTubeVideo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

/**
 * A figure for the app, in the review and in the figure list. `video` says whether it has
 * its own MP4, never where: the URL is requested with `POST /level-contents/{id}/download-url`.
 *
 * @mixin LevelContent
 */
class FigureResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'level_id' => $this->level_id,
            'level_name' => $this->level?->name,
            'name' => $this->name,
            'description' => $this->description,
            'sort_order' => $this->sort_order,
            'video_url' => $this->video_url,
            'youtube_video_id' => $this->video_url === null ? null : YouTubeVideo::idFromUrl($this->video_url),
            'video' => Arr::only($this->video_file, ['available', 'size_bytes', 'duration_seconds', 'version']),
        ];
    }
}
