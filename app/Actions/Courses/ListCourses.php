<?php

declare(strict_types=1);

namespace App\Actions\Courses;

use App\Models\Course;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Rows of the courses table: courses of the user's company with level, place, teacher
 * and weekly slots, newest first, filtered by status and by level, place or teacher name.
 */
final class ListCourses
{
    /**
     * @param  array{is_active: bool|null, search: string|null}  $filters
     * @return LengthAwarePaginator<int, Course>
     */
    public function execute(?int $companyId, array $filters, int $perPage): LengthAwarePaginator
    {
        return Course::query()
            ->when($companyId !== null, fn (Builder $query) => $query->where('company_id', $companyId))
            ->when($filters['is_active'] !== null, fn (Builder $query) => $query->where('is_active', $filters['is_active']))
            ->when($filters['search'] !== null, function (Builder $query) use ($filters): void {
                $term = '%'.addcslashes((string) $filters['search'], '%_\\').'%';

                $query->where(function (Builder $inner) use ($term): void {
                    $inner->whereHas('level', fn (Builder $level) => $level->where('name', 'like', $term))
                        ->orWhereHas('place', fn (Builder $place) => $place->where('name', 'like', $term))
                        ->orWhereHas('teacher', fn (Builder $teacher) => $teacher->where('name', 'like', $term));
                });
            })
            ->with([
                'level:id,name',
                'place:id,name',
                'teacher:id,name',
                'scheduleSlots:id,course_id,weekday,starts_at,ends_at,sort_order',
            ])
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
