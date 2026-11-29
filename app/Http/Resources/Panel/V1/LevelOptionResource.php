<?php

declare(strict_types=1);

namespace App\Http\Resources\Panel\V1;

use App\Models\Level;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Level */
class LevelOptionResource extends JsonResource
{
    /**
     * @return array{id: int, name: string, label: string, dance_type: array{id: int, name: string}|null}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'label' => $this->danceType !== null
                ? $this->danceType->name.' — '.$this->name
                : $this->name,
            'dance_type' => $this->danceType === null ? null : [
                'id' => $this->danceType->id,
                'name' => $this->danceType->name,
            ],
        ];
    }
}
