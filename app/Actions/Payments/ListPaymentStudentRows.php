<?php

declare(strict_types=1);

namespace App\Actions\Payments;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Rows of the payments table: one per active enrollment, with the date of the last payment
 * overall (`last_payment_at`) and within the reference month (`last_payment_in_month_at`).
 *
 * The dates come from correlated subqueries on `payments (course_id, student_id)`, so only
 * the rows of the requested page are aggregated.
 */
final class ListPaymentStudentRows
{
    /**
     * @return LengthAwarePaginator<int, Enrollment>
     */
    public function execute(CarbonImmutable $month, ?string $search, int $perPage): LengthAwarePaginator
    {
        return $this->query($month)
            ->when($search !== null, function (Builder $query) use ($search): void {
                $term = '%'.addcslashes((string) $search, '%_\\').'%';

                $query->whereHas('student', function (Builder $student) use ($term): void {
                    $student->where(function (Builder $inner) use ($term): void {
                        $inner->where('name', 'like', $term)
                            ->orWhere('email', 'like', $term);
                    });
                });
            })
            ->orderBy('enrollments.id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * The row of one student's active enrollment in a course, e.g. right after a payment.
     */
    public function find(CarbonImmutable $month, int $studentId, int $courseId): ?Enrollment
    {
        return $this->query($month)
            ->where('enrollments.student_id', $studentId)
            ->where('enrollments.course_id', $courseId)
            ->first();
    }

    /**
     * @return Builder<Enrollment>
     */
    private function query(CarbonImmutable $month): Builder
    {
        return Enrollment::query()
            ->select('enrollments.*')
            ->where('enrollments.status', EnrollmentStatus::Active)
            ->with([
                'student:id,name,email',
                'course' => fn ($query) => $query->select('id', 'level_id')->with('level:id,name'),
            ])
            ->addSelect([
                'last_payment_at' => $this->lastPaymentQuery(),
                'last_payment_in_month_at' => $this->lastPaymentQuery()->whereRaw(
                    'COALESCE(paid_at, created_at) BETWEEN ? AND ?',
                    [
                        $month->startOfMonth()->toDateTimeString(),
                        $month->endOfMonth()->toDateTimeString(),
                    ],
                ),
            ]);
    }

    /**
     * @return Builder<Payment>
     */
    private function lastPaymentQuery(): Builder
    {
        return Payment::query()
            ->selectRaw('MAX(COALESCE(paid_at, created_at))')
            ->whereColumn('payments.student_id', 'enrollments.student_id')
            ->whereColumn('payments.course_id', 'enrollments.course_id');
    }
}
