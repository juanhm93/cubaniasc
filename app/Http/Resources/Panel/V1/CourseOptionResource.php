<?php

declare(strict_types=1);

namespace App\Http\Resources\Panel\V1;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Course */
class CourseOptionResource extends JsonResource
{
    /**
     * @return array{id: int, label: string, level_id: int|null, is_active: bool}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->level?->name ?? 'Curso #'.$this->id,
            'level_id' => $this->level_id,
            'is_active' => (bool) $this->is_active,
        ];
    }
}
