<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Panel\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Panel\V1\PanelUserResource;
use App\Models\User;
use Illuminate\Http\Request;

final class MeController extends Controller
{
    /**
     * The signed-in team member and the panel abilities granted by their role.
     */
    public function __invoke(Request $request): PanelUserResource
    {
        /** @var User $user */
        $user = $request->user();

        return new PanelUserResource($user);
    }
}
