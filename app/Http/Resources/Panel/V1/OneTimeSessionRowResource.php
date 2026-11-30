<?php

declare(strict_types=1);

namespace App\Http\Resources\Panel\V1;

use App\Models\OneTimeSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row of the special classes table, built by `ListOneTimeSessions`.
 *
 * @mixin OneTimeSession
 */
class OneTimeSessionRowResource extends JsonResource
{
    /**
     * @return array{
     *     id: int,
     *     name: string,
     *     type: string,
     *     starts_at: string|null,
     *     ends_at: string|null,
     *     price: string|null,
     *     capacity: int|null,
     *     is_active: bool,
     *     place_name: string|null,
     *     teacher_name: string|null,
     *     attendees_count: int
     * }
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'price' => $this->price !== null ? (string) $this->price : null,
            'capacity' => $this->capacity,
            'is_active' => $this->is_active,
            'place_name' => $this->place?->name,
            'teacher_name' => $this->teacher?->name,
            'attendees_count' => (int) $this->attendees_count,
        ];
    }
}
