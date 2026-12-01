<?php

declare(strict_types=1);

namespace App\Actions\Songs;

use App\Models\RecommendedSong;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Rows of the review music table: songs with their levels, by title, filtered by level,
 * status and a text that matches the title or the artist.
 */
final class ListRecommendedSongs
{
    /**
     * @param  array{level_id: int|null, is_active: bool|null, search: string|null}  $filters
     * @return LengthAwarePaginator<int, RecommendedSong>
     */
    public function execute(array $filters, int $perPage): LengthAwarePaginator
    {
        return RecommendedSong::query()
            ->when($filters['level_id'] !== null, fn (Builder $query) => $query->whereHas(
                'levels',
                fn (Builder $levels) => $levels->whereKey($filters['level_id']),
            ))
            ->when($filters['is_active'] !== null, fn (Builder $query) => $query->where('is_active', $filters['is_active']))
            ->when($filters['search'] !== null, function (Builder $query) use ($filters): void {
                $search = '%'.addcslashes((string) $filters['search'], '%_\\').'%';

                $query->where(fn (Builder $match) => $match
                    ->where('title', 'like', $search)
                    ->orWhere('artist', 'like', $search));
            })
            ->with(['levels' => fn ($query) => $query->orderBy('sort_order')])
            ->orderBy('title')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
