<?php

declare(strict_types=1);

namespace App\Http\Resources\Panel\V1;

use App\Models\PreRegistration;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PreRegistration */
class PreRegistrationResource extends JsonResource
{
    /**
     * @return array{id: int, name: string, email: string, phone: string|null, country_label: string|null}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'country_label' => $this->country?->label(),
        ];
    }
}
