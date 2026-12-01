<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Panel\V1;

use App\Actions\Courses\ListCourseRoster;
use App\Actions\Courses\ListCourses;
use App\Actions\Courses\ResolveCurrentCourseSession;
use App\Http\Controllers\Admin\Concerns\AuthorizesCourseCompany;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\V1\IndexCoursesRequest;
use App\Http\Resources\Panel\V1\CourseResource;
use App\Http\Resources\Panel\V1\CourseRosterResource;
use App\Http\Resources\Panel\V1\CourseRowResource;
use App\Models\Course;
use App\Repositories\LevelRepository;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class CourseController extends Controller
{
    use AuthorizesCourseCompany;

    /**
     * Courses of the user's company, newest first.
     */
    public function index(IndexCoursesRequest $request, ListCourses $courses): AnonymousResourceCollection
    {
        return CourseRowResource::collection(
            $courses->execute($request->user()?->company_id, $request->filters(), $request->perPage()),
        );
    }

    /**
     * Header of the course workspace: level, place, teacher, schedule, level path,
     * next level and the class to open first.
     */
    public function show(
        Request $request,
        Course $course,
        LevelRepository $levels,
        ResolveCurrentCourseSession $currentSession,
    ): CourseResource {
        $this->authorizeCourseCompany($request, $course);

        $course->load([
            'level:id,name,slug,sort_order,dance_type_id',
            'place:id,name',
            'teacher:id,name',
            'scheduleSlots',
            'courseLevels.level:id,name',
        ]);

        return new CourseResource(
            $course,
            $course->level === null ? null : $levels->nextLevelOf($course->level),
            $currentSession->execute($course),
        );
    }

    /**
     * Students actively enrolled in the course.
     */
    public function students(Request $request, Course $course, ListCourseRoster $roster): AnonymousResourceCollection
    {
        $this->authorizeCourseCompany($request, $course);

        return CourseRosterResource::collection($roster->execute($course));
    }
}
