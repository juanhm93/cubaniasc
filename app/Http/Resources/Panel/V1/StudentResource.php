<?php

declare(strict_types=1);

namespace App\Http\Resources\Panel\V1;

use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The student's profile with their enrollments. Load `enrollments.course.level` first.
 *
 * @mixin Student
 */
class StudentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'dni' => $this->dni,
            'birthday' => $this->birthday?->toDateString(),
            'phone' => $this->phone,
            'address' => $this->address,
            'city' => $this->city,
            'state' => $this->state,
            'zip' => $this->zip,
            'country' => $this->country,
            'emergency_contact_name' => $this->emergency_contact_name,
            'emergency_contact_phone' => $this->emergency_contact_phone,
            'enrollments' => $this->enrollments->map(fn (Enrollment $enrollment): array => [
                'id' => $enrollment->id,
                'course_id' => $enrollment->course_id,
                'course_label' => $enrollment->course?->level?->name ?? 'Curso #'.$enrollment->course_id,
                'status' => $enrollment->status->value,
            ])->values()->all(),
        ];
    }
}
