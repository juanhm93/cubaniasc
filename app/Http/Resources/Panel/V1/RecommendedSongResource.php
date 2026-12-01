<?php

declare(strict_types=1);

namespace App\Http\Resources\Panel\V1;

use App\Models\Level;
use App\Models\RecommendedSong;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A song of the review music table. Unlike the student APIs it carries the file's key,
 * which the edit form sends back to keep the same file.
 *
 * @mixin RecommendedSong
 */
class RecommendedSongResource extends JsonResource
{
    /**
     * @return array{
     *     id: int,
     *     title: string,
     *     artist: string,
     *     audio_file_path: string|null,
     *     audio: array{available: bool, format: string|null, size_bytes: int|null, duration_seconds: int|null, version: int},
     *     is_active: bool,
     *     levels: list<array{id: int, name: string}>
     * }
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'artist' => $this->artist,
            'audio_file_path' => $this->audio_file_path,
            'audio' => $this->audio_file,
            'is_active' => $this->is_active,
            'levels' => $this->levels
                ->map(fn (Level $level): array => ['id' => $level->id, 'name' => $level->name])
                ->values()
                ->all(),
        ];
    }
}
