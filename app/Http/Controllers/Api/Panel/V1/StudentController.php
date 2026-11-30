<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Panel\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Panel\V1\StudentResource;
use App\Models\Student;
use Illuminate\Support\Facades\Gate;

final class StudentController extends Controller
{
    /**
     * The student's profile and enrollments.
     */
    public function show(Student $student): StudentResource
    {
        Gate::authorize('view', $student);

        $student->load([
            'enrollments' => fn ($query) => $query
                ->orderByDesc('id')
                ->with(['course' => fn ($course) => $course->select('id', 'level_id')->with('level:id,name')]),
        ]);

        return new StudentResource($student);
    }
}
