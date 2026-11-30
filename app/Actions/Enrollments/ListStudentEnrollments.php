<?php

declare(strict_types=1);

namespace App\Actions\Enrollments;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Rows of the students table: one per enrollment of a course of the user's company,
 * newest first, filtered by course, level, status (`active` or `inactive`) and student name or email.
 */
final class ListStudentEnrollments
{
    /**
     * @param  array{course_id: int|null, level_id: int|null, status: string|null, search: string|null}  $filters
     * @return LengthAwarePaginator<int, Enrollment>
     */
    public function execute(?int $companyId, array $filters, int $perPage): LengthAwarePaginator
    {
        return Enrollment::query()
            ->with([
                'student:id,name,email',
                'course' => fn ($query) => $query->select('id', 'level_id', 'company_id')->with('level:id,name'),
            ])
            ->whereHas('student')
            ->whereHas('course', function (Builder $query) use ($companyId): void {
                if ($companyId !== null) {
                    $query->where('company_id', $companyId);
                }
            })
            ->when($filters['course_id'] !== null, fn (Builder $query) => $query->where('course_id', $filters['course_id']))
            ->when($filters['level_id'] !== null, fn (Builder $query) => $query->whereHas(
                'course',
                fn (Builder $course) => $course->where('level_id', $filters['level_id']),
            ))
            ->when($filters['status'] === 'active', fn (Builder $query) => $query->where('status', EnrollmentStatus::Active))
            ->when($filters['status'] === 'inactive', fn (Builder $query) => $query->whereIn('status', [
                EnrollmentStatus::Completed,
                EnrollmentStatus::Withdrawn,
            ]))
            ->when($filters['search'] !== null, function (Builder $query) use ($filters): void {
                $term = '%'.addcslashes((string) $filters['search'], '%_\\').'%';

                $query->whereHas('student', function (Builder $student) use ($term): void {
                    $student->where(function (Builder $inner) use ($term): void {
                        $inner->where('name', 'like', $term)
                            ->orWhere('email', 'like', $term);
                    });
                });
            })
            ->orderByDesc('enrollments.id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
