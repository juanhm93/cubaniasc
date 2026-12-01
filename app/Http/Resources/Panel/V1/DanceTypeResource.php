<?php

declare(strict_types=1);

namespace App\Http\Resources\Panel\V1;

use App\Models\DanceType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A dance type of the content catalog. The counts come from `DanceType::contentCounts()`
 * and the levels (with their figures) only when loaded.
 *
 * @mixin DanceType
 */
class DanceTypeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'sort_order' => (int) $this->sort_order,
            'levels_count' => $this->whenCounted('levels', fn (mixed $count): int => (int) $count),
            'figures_count' => $this->whenCounted('figures', fn (mixed $count): int => (int) $count),
            'empty_levels_count' => $this->whenCounted('empty_levels', fn (mixed $count): int => (int) $count),
            'figures_without_video_count' => $this->whenCounted('figures_without_video', fn (mixed $count): int => (int) $count),
            'figures_without_description_count' => $this->whenCounted('figures_without_description', fn (mixed $count): int => (int) $count),
            'levels' => LevelResource::collection($this->whenLoaded('levels')),
        ];
    }
}
