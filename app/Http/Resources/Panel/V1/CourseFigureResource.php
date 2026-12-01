<?php

declare(strict_types=1);

namespace App\Http\Resources\Panel\V1;

use App\Models\LevelContent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A figure of the course's level with whether the group already saw it. The `covered`
 * attribute is set by `ListCourseFigureProgress` or `SetCourseFigureCoverage`.
 *
 * @mixin LevelContent
 */
class CourseFigureResource extends JsonResource
{
    /**
     * @return array{id: int, name: string, sort_order: int, video_url: string|null, covered: bool}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'sort_order' => (int) $this->sort_order,
            'video_url' => $this->video_url,
            'covered' => (bool) $this->getAttribute('covered'),
        ];
    }
}
