<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\V1\Concerns;

use App\Models\Course;

/**
 * Requests on a `{course}` route: the course must belong to the user's company. Checked
 * in `authorize()` so another company's course answers 403 before its data is validated.
 */
trait AuthorizesRouteCourse
{
    public function authorize(): bool
    {
        return $this->routeCourse()->isManageableBy($this->user());
    }

    protected function routeCourse(): Course
    {
        $course = $this->route('course');

        abort_unless($course instanceof Course, 404);

        return $course;
    }
}
