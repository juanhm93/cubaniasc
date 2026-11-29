<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Panel\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\V1\IndexPreRegistrationsRequest;
use App\Http\Resources\Panel\V1\PreRegistrationResource;
use App\Models\PreRegistration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class PreRegistrationController extends Controller
{
    /**
     * Pre-registrations waiting to be enrolled, newest first.
     */
    public function index(IndexPreRegistrationsRequest $request): AnonymousResourceCollection
    {
        $search = $request->search();
        $preRegistrationId = $request->preRegistrationId();

        $preRegistrations = PreRegistration::query()
            ->when($preRegistrationId !== null, fn (Builder $query) => $query->whereKey($preRegistrationId))
            ->when($search !== null, function (Builder $query) use ($search): void {
                $term = '%'.addcslashes((string) $search, '%_\\').'%';

                $query->where(function (Builder $inner) use ($term): void {
                    $inner->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('phone', 'like', $term);
                });
            })
            ->orderByDesc('id')
            ->paginate($request->perPage(), ['id', 'name', 'email', 'phone', 'country'])
            ->withQueryString();

        return PreRegistrationResource::collection($preRegistrations);
    }
}
