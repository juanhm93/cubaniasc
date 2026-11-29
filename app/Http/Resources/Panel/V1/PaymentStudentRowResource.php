<?php

declare(strict_types=1);

namespace App\Http\Resources\Panel\V1;

use App\Models\Enrollment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row of the payments table, built by `ListPaymentStudentRows`.
 *
 * @mixin Enrollment
 */
class PaymentStudentRowResource extends JsonResource
{
    /**
     * @return array{
     *     enrollment_id: int,
     *     student_id: int,
     *     course_id: int,
     *     student_name: string,
     *     student_email: string,
     *     course_label: string,
     *     last_payment_at: string|null,
     *     last_payment_in_selected_month_at: string|null
     * }
     */
    public function toArray(Request $request): array
    {
        return [
            'enrollment_id' => $this->id,
            'student_id' => $this->student_id,
            'course_id' => $this->course_id,
            'student_name' => $this->student?->name ?? '',
            'student_email' => $this->student?->email ?? '',
            'course_label' => $this->course?->level?->name ?? 'Curso #'.$this->course_id,
            'last_payment_at' => $this->isoDate($this->getAttribute('last_payment_at')),
            'last_payment_in_selected_month_at' => $this->isoDate($this->getAttribute('last_payment_in_month_at')),
        ];
    }

    private function isoDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse((string) $value)->toIso8601String();
    }
}
