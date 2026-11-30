<?php

declare(strict_types=1);

namespace App\Actions\OneTimeSessions;

use App\Models\OneTimeSession;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Rows of the special classes table: sessions of the user's company with their place,
 * teacher and attendee count, newest start first, filtered by type, status and name.
 */
final class ListOneTimeSessions
{
    /**
     * @param  array{type: string|null, is_active: bool|null, search: string|null}  $filters
     * @return LengthAwarePaginator<int, OneTimeSession>
     */
    public function execute(?int $companyId, array $filters, int $perPage): LengthAwarePaginator
    {
        return OneTimeSession::query()
            ->when($companyId !== null, fn (Builder $query) => $query->where('company_id', $companyId))
            ->when($filters['type'] !== null, fn (Builder $query) => $query->where('type', $filters['type']))
            ->when($filters['is_active'] !== null, fn (Builder $query) => $query->where('is_active', $filters['is_active']))
            ->when($filters['search'] !== null, function (Builder $query) use ($filters): void {
                $query->where('name', 'like', '%'.addcslashes((string) $filters['search'], '%_\\').'%');
            })
            ->with([
                'place:id,name',
                'teacher:id,name',
            ])
            ->withCount('attendees')
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
