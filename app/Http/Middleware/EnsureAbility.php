<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\PlatformAbility;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets the request through when the user holds at least one of the given platform abilities
 * (`ability:courses` or `ability:courses,students`).
 *
 * With a Sanctum token, that ability must also be listed explicitly on the token, so a
 * token can only narrow down what the user's role already allows.
 */
final class EnsureAbility
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$abilities): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $this->allowsAny($user, $abilities)) {
            throw new AuthorizationException('You are not authorized to access this section.');
        }

        return $next($request);
    }

    /**
     * @param  list<string>  $abilities
     */
    private function allowsAny(User $user, array $abilities): bool
    {
        $token = $user->currentAccessToken();
        $tokenAbilities = $token instanceof PersonalAccessToken ? (array) $token->abilities : null;

        foreach ($abilities as $ability) {
            $platformAbility = PlatformAbility::tryFrom($ability);

            if ($platformAbility === null || ! $user->hasAbility($platformAbility)) {
                continue;
            }

            if ($tokenAbilities === null || in_array($platformAbility->value, $tokenAbilities, true)) {
                return true;
            }
        }

        return false;
    }
}
