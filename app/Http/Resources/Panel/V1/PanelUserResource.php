<?php

declare(strict_types=1);

namespace App\Http\Resources\Panel\V1;

use App\Models\User;
use App\Support\RoleAccess;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class PanelUserResource extends JsonResource
{
    /**
     * @return array{
     *     id: int,
     *     name: string,
     *     email: string,
     *     company_id: int|null,
     *     is_owner: bool,
     *     role: array{slug: string, name: string}|null,
     *     abilities: array<string, bool>
     * }
     */
    public function toArray(Request $request): array
    {
        $this->resource->loadMissing('role:id,name,slug');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'company_id' => $this->company_id,
            'is_owner' => $this->isOwner(),
            'role' => $this->role === null ? null : [
                'slug' => $this->role->slug,
                'name' => $this->role->name,
            ],
            'abilities' => RoleAccess::mapFor($this->resource),
        ];
    }
}
