<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate for the internal panel API (`/api/panel/v1`): only active team members may use it,
 * whether they come with the web session or with a Sanctum token.
 *
 * Student tokens (`app`, `review`) are rejected, and a staff token must carry the
 * explicit `panel` ability: a token created without abilities gets `*`, which is not enough.
 */
final class EnsurePanelUser
{
    public const TOKEN_ABILITY = 'panel';

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->isActive()) {
            throw new AuthorizationException('No tienes acceso al panel.');
        }

        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken && ! in_array(self::TOKEN_ABILITY, (array) $token->abilities, true)) {
            throw new AuthorizationException('Este token no tiene acceso al panel.');
        }

        return $next($request);
    }
}
