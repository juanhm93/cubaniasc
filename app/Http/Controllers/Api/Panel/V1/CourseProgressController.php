<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Panel\V1;

use App\Actions\Courses\ListCourseFigureProgress;
use App\Actions\Courses\SetCourseFigureCoverage;
use App\Http\Controllers\Admin\Concerns\AuthorizesCourseCompany;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\V1\UpdateCourseProgressRequest;
use App\Http\Resources\Panel\V1\CourseFigureResource;
use App\Models\Course;
use App\Models\LevelContent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class CourseProgressController extends Controller
{
    use AuthorizesCourseCompany;

    /**
     * Figures of the course's current level and which ones the group already saw.
     */
    public function show(Request $request, Course $course, ListCourseFigureProgress $progress): AnonymousResourceCollection
    {
        $this->authorizeCourseCompany($request, $course);

        return CourseFigureResource::collection($progress->execute($course));
    }

    /**
     * Mark a figure as seen by the group, or unmark it.
     */
    public function update(
        UpdateCourseProgressRequest $request,
        Course $course,
        SetCourseFigureCoverage $setCoverage,
    ): CourseFigureResource {
        $figure = LevelContent::query()->findOrFail(
            $request->levelContentId(),
            ['id', 'level_id', 'name', 'sort_order', 'video_url'],
        );

        return new CourseFigureResource($setCoverage->execute($course, $figure, $request->covered()));
    }
}
