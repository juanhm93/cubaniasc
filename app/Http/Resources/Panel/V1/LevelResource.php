<?php

declare(strict_types=1);

namespace App\Http\Resources\Panel\V1;

use App\Models\Level;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A level of the content catalog. Its dance type and figures are included only when loaded.
 *
 * @mixin Level
 */
class LevelResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'dance_type_id' => (int) $this->dance_type_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'sort_order' => (int) $this->sort_order,
            'dance_type' => $this->whenLoaded('danceType', fn (): ?array => $this->danceType === null ? null : [
                'id' => $this->danceType->id,
                'name' => $this->danceType->name,
            ]),
            'level_contents' => LevelContentResource::collection($this->whenLoaded('levelContents')),
        ];
    }
}
