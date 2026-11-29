<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Panel\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Panel\V1\CourseOptionResource;
use App\Http\Resources\Panel\V1\LevelOptionResource;
use App\Http\Resources\Panel\V1\OptionResource;
use App\Models\Course;
use App\Models\Level;
use App\Models\Place;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Choices shared by the panel's filters and forms. Places, teachers and courses are
 * limited to the user's company, the same way the Inertia screens do it today.
 */
final class OptionController extends Controller
{
    public function places(Request $request): AnonymousResourceCollection
    {
        $companyId = $request->user()?->company_id;

        $places = Place::query()
            ->when($companyId !== null, fn ($query) => $query->where('company_id', $companyId))
            ->orderBy('name')
            ->get(['id', 'name']);

        return OptionResource::collection($places);
    }

    public function teachers(Request $request): AnonymousResourceCollection
    {
        $companyId = $request->user()?->company_id;

        $teachers = User::query()
            ->when($companyId !== null, fn ($query) => $query->where('company_id', $companyId))
            ->orderBy('name')
            ->get(['id', 'name']);

        return OptionResource::collection($teachers);
    }

    public function levels(): AnonymousResourceCollection
    {
        $levels = Level::query()
            ->with('danceType:id,name')
            ->orderBy('dance_type_id')
            ->orderBy('sort_order')
            ->get(['id', 'name', 'dance_type_id']);

        return LevelOptionResource::collection($levels);
    }

    public function courses(Request $request): AnonymousResourceCollection
    {
        $companyId = $request->user()?->company_id;

        $courses = Course::query()
            ->when($companyId !== null, fn ($query) => $query->where('company_id', $companyId))
            ->with('level:id,name')
            ->orderByDesc('id')
            ->get(['id', 'level_id', 'is_active']);

        return CourseOptionResource::collection($courses);
    }
}
