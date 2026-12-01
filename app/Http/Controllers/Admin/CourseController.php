<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Courses\AdvanceCourseLevel;
use App\Http\Controllers\Admin\Concerns\AuthorizesCourseCompany;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCourseRequest;
use App\Http\Requests\UpdateAdminCourseRequest;
use App\Http\Requests\UpdateCourseReviewSettingsRequest;
use App\Models\Course;
use App\Models\CourseScheduleSlot;
use App\Models\Level;
use App\Models\Place;
use App\Models\User;
use App\Repositories\LevelRepository;
use App\Support\ReviewSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    use AuthorizesCourseCompany;

    public function __construct(private readonly LevelRepository $levels) {}

    /**
     * Courses list; the rows load from `api/panel/v1/courses`.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('admin/courses/index', [
            'filters' => [
                'is_active' => $request->query('is_active'),
                'search' => $request->query('search'),
            ],
            'canDeleteCourses' => $request->user()?->isOwner() ?? false,
        ]);
    }

    /**
     * Form to create a course with flexible weekly slots.
     */
    public function create(Request $request): Response
    {
        $companyId = $request->user()?->company_id;

        $levels = Level::query()
            ->with('danceType:id,name')
            ->orderBy('dance_type_id')
            ->orderBy('sort_order')
            ->get(['id', 'name', 'dance_type_id'])
            ->map(fn (Level $level): array => [
                'id' => $level->id,
                'name' => $level->danceType !== null
                    ? $level->danceType->name.' — '.$level->name
                    : $level->name,
            ]);

        $places = Place::query()
            ->when($companyId !== null, fn ($query) => $query->where('company_id', $companyId))
            ->orderBy('name')
            ->get(['id', 'name']);

        $teachers = User::query()
            ->when($companyId !== null, fn ($query) => $query->where('company_id', $companyId))
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('admin/courses/create', [
            'levels' => $levels,
            'places' => $places,
            'teachers' => $teachers,
        ]);
    }

    /**
     * Persist new course and schedule slots.
     */
    public function store(StoreCourseRequest $request): RedirectResponse
    {
        $companyId = $request->user()?->company_id;

        if ($companyId === null) {
            abort(403, 'Tu usuario debe estar asociado a una academia.');
        }

        $slots = $request->validatedSlots();

        $data = $request->validated();

        $course = DB::transaction(function () use ($data, $companyId, $slots): Course {
            $course = Course::query()->create([
                'level_id' => $data['level_id'],
                'schedule_id' => null,
                'price' => $data['price'],
                'company_id' => $companyId,
                'place_id' => $data['place_id'],
                'user_id' => $data['user_id'],
                'is_active' => (bool) $data['is_active'],
            ]);

            foreach ($slots as $index => $slot) {
                CourseScheduleSlot::query()->create([
                    'course_id' => $course->id,
                    'weekday' => $slot['weekday'],
                    'starts_at' => $slot['starts_at'],
                    'ends_at' => $slot['ends_at'],
                    'sort_order' => $index,
                ]);
            }

            return $course;
        });

        return redirect()->route('admin.courses.show', $course);
    }

    /**
     * Course workspace. Header, roster, attendance and figures load from
     * `api/panel/v1/courses/{course}/*`; only the review settings form stays here.
     */
    public function show(Request $request, Course $course): Response
    {
        $this->authorizeCourseCompany($request, $course);

        $course->load('level:id,name,slug,sort_order,dance_type_id,review_duration_seconds');

        return Inertia::render('admin/courses/show', [
            'courseId' => $course->id,
            'reviewSettings' => $this->reviewSettingsPayload($course),
        ]);
    }

    /**
     * Review mode of the course, its saved custom values and the normal ones, so the form
     * can show what normal means and prefill custom with sensible values.
     *
     * @return array{custom: bool, values: array{previous_levels_count: int|null, figure_options_count: int, figure_selection_count: int, duration_minutes: int}, defaults: array{previous_levels_count: null, figure_options_count: int, figure_selection_count: int, duration_minutes: int}, available_previous_levels: int, limits: array{max_figure_options: int, min_duration_minutes: int, max_duration_minutes: int}}|null
     */
    private function reviewSettingsPayload(Course $course): ?array
    {
        if ($course->level === null) {
            return null;
        }

        $defaults = ReviewSettings::defaultsFor($course->level);

        return [
            'custom' => $course->review_custom_settings,
            'values' => [
                'previous_levels_count' => $course->review_previous_levels_count,
                'figure_options_count' => $course->review_figure_options_count ?? $defaults->figureOptionsCount,
                'figure_selection_count' => $course->review_figure_selection_count ?? $defaults->figureSelectionCount,
                'duration_minutes' => intdiv($course->review_duration_seconds ?? $defaults->durationSeconds, 60),
            ],
            'defaults' => [
                'previous_levels_count' => null,
                'figure_options_count' => $defaults->figureOptionsCount,
                'figure_selection_count' => $defaults->figureSelectionCount,
                'duration_minutes' => intdiv($defaults->durationSeconds, 60),
            ],
            'available_previous_levels' => $this->levels->countPreviousLevelsOf($course->level),
            'limits' => [
                'max_figure_options' => UpdateCourseReviewSettingsRequest::MAX_FIGURE_OPTIONS,
                'min_duration_minutes' => UpdateCourseReviewSettingsRequest::MIN_DURATION_MINUTES,
                'max_duration_minutes' => UpdateCourseReviewSettingsRequest::MAX_DURATION_MINUTES,
            ],
        ];
    }

    public function update(UpdateAdminCourseRequest $request, Course $course): RedirectResponse
    {
        $this->authorizeCourseCompany($request, $course);

        $data = $request->validated();

        $course->update([
            'is_active' => (bool) $data['is_active'],
            'user_id' => $data['user_id'],
            'place_id' => $data['place_id'],
        ]);

        return redirect()->route('admin.courses.show', $course);
    }

    /**
     * Soft delete a course (owner only, enforced by route middleware).
     */
    public function destroy(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourseCompany($request, $course);

        $course->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Curso eliminado.',
        ]);

        return redirect()->route('admin.courses.index');
    }

    public function advanceLevel(Request $request, Course $course, AdvanceCourseLevel $advanceCourseLevel): RedirectResponse
    {
        $this->authorizeCourseCompany($request, $course);

        if ($advanceCourseLevel->execute($course) === null) {
            return redirect()->route('admin.courses.show', $course)->withErrors([
                'level' => $course->level === null
                    ? 'El curso no tiene nivel asignado.'
                    : 'No hay un nivel siguiente en esta modalidad.',
            ]);
        }

        return redirect()->route('admin.courses.show', $course);
    }
}
