<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Panel\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\V1\IndexCourseSessionsRequest;
use App\Http\Resources\Panel\V1\CourseSessionResource;
use App\Models\Course;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class CourseSessionController extends Controller
{
    /**
     * Classes of the course, newest first.
     */
    public function index(IndexCourseSessionsRequest $request, Course $course): AnonymousResourceCollection
    {
        $sessions = $course->courseSessions()
            ->orderByDesc('session_date')
            ->orderByDesc('id')
            ->paginate($request->perPage(), ['id', 'course_id', 'session_date', 'starts_at', 'ends_at'])
            ->withQueryString();

        return CourseSessionResource::collection($sessions);
    }
}
