<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Panel\V1;

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Models\Attendance;
use App\Models\Company;
use App\Models\Course;
use App\Models\CourseLevelContentProgress;
use App\Models\CourseScheduleSlot;
use App\Models\CourseSession;
use App\Models\DanceType;
use App\Models\Enrollment;
use App\Models\Level;
use App\Models\LevelContent;
use App\Models\Place;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PanelCoursesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function rolesWithCourses(): array
    {
        return [
            'admin' => ['admin'],
            'admin_staff' => ['admin_staff'],
            'teacher' => ['teacher'],
            'staff' => ['staff'],
        ];
    }

    /**
     * Every read endpoint of the course workspace, for the access tests.
     *
     * @return array<string, array{string}>
     */
    public static function courseReadEndpoints(): array
    {
        return [
            'show' => ['panel.v1.courses.show'],
            'students' => ['panel.v1.courses.students'],
            'sessions' => ['panel.v1.courses.sessions.index'],
            'progress' => ['panel.v1.courses.progress.show'],
        ];
    }

    #[DataProvider('rolesWithCourses')]
    public function test_roles_with_courses_can_read_the_course_workspace(string $slug): void
    {
        $user = $this->createUserWithRole($slug);
        $course = $this->courseFor($user);

        $this->actingAs($user);

        $this->getJson(route('panel.v1.courses.index'))->assertOk();
        $this->getJson(route('panel.v1.courses.show', $course))->assertOk();
        $this->getJson(route('panel.v1.courses.students', $course))->assertOk();
        $this->getJson(route('panel.v1.courses.sessions.index', $course))->assertOk();
        $this->getJson(route('panel.v1.courses.attendance.show', [$course, 'date' => '2026-11-18']))->assertOk();
        $this->getJson(route('panel.v1.courses.progress.show', $course))->assertOk();
    }

    public function test_role_without_courses_is_forbidden(): void
    {
        $user = $this->createUserWithRole('visitor');
        $course = $this->courseFor($user);

        $this->actingAs($user);

        $this->getJson(route('panel.v1.courses.index'))->assertForbidden();
        $this->getJson(route('panel.v1.courses.show', $course))->assertForbidden();
        $this->putJson(route('panel.v1.courses.progress.update', $course), [])->assertForbidden();
    }

    public function test_token_needs_the_courses_ability(): void
    {
        $user = $this->createUserWithRole('admin');
        $token = $user->createToken('integration', ['panel', 'payments'])->plainTextToken;

        $this->withToken($token)->getJson(route('panel.v1.courses.index'))->assertForbidden();
    }

    public function test_token_with_the_courses_ability_is_accepted(): void
    {
        $user = $this->createUserWithRole('staff');

        $this->withToken($user->createToken('integration', ['panel', 'courses'])->plainTextToken)
            ->getJson(route('panel.v1.courses.index'))
            ->assertOk();
    }

    public function test_student_token_is_forbidden(): void
    {
        $student = Student::factory()->create();

        $this->withToken($student->createToken('student', ['app'])->plainTextToken)
            ->getJson(route('panel.v1.courses.index'))
            ->assertForbidden();
    }

    #[DataProvider('courseReadEndpoints')]
    public function test_course_of_another_company_is_forbidden(string $routeName): void
    {
        $user = $this->createUserWithRole('admin', ['company_id' => Company::factory()->create()->id]);
        $foreignCourse = Course::factory()->create();

        $this->actingAs($user);

        $this->getJson(route($routeName, $foreignCourse))->assertForbidden();
    }

    public function test_writes_on_a_course_of_another_company_are_forbidden(): void
    {
        $user = $this->createUserWithRole('admin', ['company_id' => Company::factory()->create()->id]);
        $foreignCourse = Course::factory()->create();
        $student = $this->enroll($foreignCourse);
        $figure = LevelContent::factory()->create(['level_id' => $foreignCourse->level_id]);

        $this->actingAs($user);

        $this->getJson(route('panel.v1.courses.attendance.show', [$foreignCourse, 'date' => '2026-11-18']))
            ->assertForbidden();

        $this->putJson(route('panel.v1.courses.attendance.update', $foreignCourse), [
            'date' => '2026-11-18',
            'student_id' => $student->id,
            'status' => 'present',
        ])->assertForbidden();

        $this->putJson(route('panel.v1.courses.progress.update', $foreignCourse), [
            'level_content_id' => $figure->id,
            'covered' => true,
        ])->assertForbidden();

        $this->assertDatabaseCount('course_sessions', 0);
        $this->assertDatabaseCount('attendances', 0);
        $this->assertDatabaseCount('course_level_content_progress', 0);
    }

    public function test_index_lists_courses_of_the_user_company_newest_first(): void
    {
        $admin = $this->createUserWithRole('admin');
        $teacher = User::factory()->create(['company_id' => $admin->company_id, 'name' => 'Yoel Profe']);
        $place = Place::factory()->create(['company_id' => $admin->company_id, 'name' => 'Sala Habana']);
        $level = Level::factory()->create(['name' => 'Casino Básico']);

        $older = $this->courseFor($admin, [
            'level_id' => $level->id,
            'place_id' => $place->id,
            'user_id' => $teacher->id,
            'price' => 40,
        ]);
        CourseScheduleSlot::query()->where('course_id', $older->id)->delete();
        CourseScheduleSlot::query()->create([
            'course_id' => $older->id,
            'weekday' => 3,
            'starts_at' => '19:00:00',
            'ends_at' => '20:30:00',
            'sort_order' => 1,
        ]);
        CourseScheduleSlot::query()->create([
            'course_id' => $older->id,
            'weekday' => 1,
            'starts_at' => '18:00:00',
            'ends_at' => '19:30:00',
            'sort_order' => 0,
        ]);
        $newer = $this->courseFor($admin);
        Course::factory()->create();

        $this->actingAs($admin);

        $this->getJson(route('panel.v1.courses.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id)
            ->assertJsonPath('data.1.is_active', true)
            ->assertJsonPath('data.1.price', '40.00')
            ->assertJsonPath('data.1.level_name', 'Casino Básico')
            ->assertJsonPath('data.1.place_name', 'Sala Habana')
            ->assertJsonPath('data.1.teacher_name', 'Yoel Profe')
            ->assertJsonPath('data.1.schedule_summary', 'Lun 18:00–19:30 · Mié 19:00–20:30');
    }

    public function test_index_is_paginated(): void
    {
        $admin = $this->createUserWithRole('admin');
        Course::factory()->count(22)->create([
            'company_id' => $admin->company_id,
            'user_id' => $admin->id,
        ]);

        $this->actingAs($admin);

        $this->getJson(route('panel.v1.courses.index'))
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.last_page', 2);

        $this->getJson(route('panel.v1.courses.index', ['page' => 2]))
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_index_can_be_filtered_by_status_and_search(): void
    {
        $admin = $this->createUserWithRole('admin');
        $casino = $this->courseFor($admin, ['level_id' => Level::factory()->create(['name' => 'Casino Intermedio'])->id]);
        $rueda = $this->courseFor($admin, [
            'level_id' => Level::factory()->create(['name' => 'Rueda'])->id,
            'place_id' => Place::factory()->create(['company_id' => $admin->company_id, 'name' => 'Sede Altamira'])->id,
        ]);
        $inactive = $this->courseFor($admin, [
            'is_active' => false,
            'user_id' => User::factory()->create(['company_id' => $admin->company_id, 'name' => 'Mayelín'])->id,
        ]);

        $this->actingAs($admin);

        $this->assertCourseIds(['is_active' => 0], [$inactive->id]);
        $this->assertCourseIds(['is_active' => 1], [$casino->id, $rueda->id]);
        $this->assertCourseIds(['search' => 'casino'], [$casino->id]);
        $this->assertCourseIds(['search' => 'altamira'], [$rueda->id]);
        $this->assertCourseIds(['search' => 'mayel'], [$inactive->id]);
        $this->assertCourseIds(['search' => 'casino', 'is_active' => 0], []);
    }

    public function test_index_rejects_invalid_filters(): void
    {
        $this->actingAs($this->createUserWithRole('admin'));

        $this->getJson(route('panel.v1.courses.index', ['is_active' => 'maybe', 'per_page' => 500]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['is_active', 'per_page']);
    }

    public function test_show_returns_the_course_header(): void
    {
        $this->travelTo(Carbon::parse('2026-11-20 12:00:00'));

        $admin = $this->createUserWithRole('admin');
        $danceType = DanceType::factory()->create();
        $basic = Level::factory()->create(['dance_type_id' => $danceType->id, 'sort_order' => 10, 'name' => 'Básico']);
        $intermediate = Level::factory()->create(['dance_type_id' => $danceType->id, 'sort_order' => 20, 'name' => 'Intermedio']);
        $teacher = User::factory()->create(['company_id' => $admin->company_id, 'name' => 'Yoel Profe']);
        $course = $this->courseFor($admin, ['level_id' => $basic->id, 'user_id' => $teacher->id, 'price' => 55]);

        CourseSession::factory()->create(['course_id' => $course->id, 'session_date' => '2026-11-10']);
        $held = CourseSession::factory()->create(['course_id' => $course->id, 'session_date' => '2026-11-18']);
        CourseSession::factory()->create(['course_id' => $course->id, 'session_date' => '2026-11-25']);

        $this->actingAs($admin);

        $this->getJson(route('panel.v1.courses.show', $course))
            ->assertOk()
            ->assertJsonPath('data.id', $course->id)
            ->assertJsonPath('data.price', '55.00')
            ->assertJsonPath('data.level.name', 'Básico')
            ->assertJsonPath('data.teacher.name', 'Yoel Profe')
            ->assertJsonPath('data.place.id', $course->place_id)
            ->assertJsonPath('data.schedule_slots.0.starts_at', '18:00')
            ->assertJsonPath('data.levels_path.0.name', 'Básico')
            ->assertJsonPath('data.next_level.id', $intermediate->id)
            ->assertJsonPath('data.current_session_id', $held->id);
    }

    public function test_show_opens_the_next_class_when_none_was_held_yet(): void
    {
        $this->travelTo(Carbon::parse('2026-11-20 12:00:00'));

        $admin = $this->createUserWithRole('admin');
        $course = $this->courseFor($admin);
        $upcoming = CourseSession::factory()->create(['course_id' => $course->id, 'session_date' => '2026-12-01']);

        $this->actingAs($admin);

        $this->getJson(route('panel.v1.courses.show', $course))
            ->assertOk()
            ->assertJsonPath('data.current_session_id', $upcoming->id)
            ->assertJsonPath('data.next_level', null);
    }

    public function test_students_lists_the_active_roster_without_deleted_students(): void
    {
        $admin = $this->createUserWithRole('admin');
        $course = $this->courseFor($admin);
        $active = $this->enroll($course, ['name' => 'Alumno activo']);
        $this->enroll($course, [], EnrollmentStatus::Withdrawn);
        $this->enroll($course)->delete();

        $this->actingAs($admin);

        $this->getJson(route('panel.v1.courses.students', $course))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.student_id', $active->id)
            ->assertJsonPath('data.0.student_name', 'Alumno activo')
            ->assertJsonPath('data.0.student_email', $active->email);
    }

    public function test_sessions_are_paginated_newest_first(): void
    {
        $admin = $this->createUserWithRole('admin');
        $course = $this->courseFor($admin);
        $older = CourseSession::factory()->create([
            'course_id' => $course->id,
            'session_date' => '2026-10-01',
            'starts_at' => '18:00:00',
        ]);
        $newer = CourseSession::factory()->create(['course_id' => $course->id, 'session_date' => '2026-11-01']);
        CourseSession::factory()->create();

        $this->actingAs($admin);

        $this->getJson(route('panel.v1.courses.sessions.index', $course))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.0.starts_at', null)
            ->assertJsonPath('data.1.id', $older->id)
            ->assertJsonPath('data.1.session_date', '2026-10-01')
            ->assertJsonPath('data.1.starts_at', '18:00');

        $this->getJson(route('panel.v1.courses.sessions.index', [$course, 'per_page' => 1, 'page' => 2]))
            ->assertOk()
            ->assertJsonPath('data.0.id', $older->id)
            ->assertJsonPath('meta.last_page', 2);
    }

    public function test_attendance_of_a_day_lists_every_student_of_the_roster(): void
    {
        $admin = $this->createUserWithRole('admin');
        $course = $this->courseFor($admin);
        $session = CourseSession::factory()->create(['course_id' => $course->id, 'session_date' => '2026-11-18']);
        CourseSession::factory()->create(['session_date' => '2026-11-18']);
        $marked = $this->enroll($course);
        $unmarked = $this->enroll($course);
        Attendance::query()->create([
            'course_session_id' => $session->id,
            'student_id' => $marked->id,
            'status' => AttendanceStatus::Present,
        ]);

        $this->actingAs($admin);

        $this->getJson(route('panel.v1.courses.attendance.show', [$course, 'date' => '2026-11-18']))
            ->assertOk()
            ->assertJsonPath('data.date', '2026-11-18')
            ->assertJsonPath('data.session.id', $session->id)
            ->assertJsonPath('data.students', [
                ['student_id' => $marked->id, 'status' => 'present'],
                ['student_id' => $unmarked->id, 'status' => null],
            ]);
    }

    public function test_attendance_of_a_day_without_class_is_unmarked_and_creates_nothing(): void
    {
        $admin = $this->createUserWithRole('admin');
        $course = $this->courseFor($admin);
        $student = $this->enroll($course);

        $this->actingAs($admin);

        $this->getJson(route('panel.v1.courses.attendance.show', [$course, 'date' => '2026-11-18']))
            ->assertOk()
            ->assertJsonPath('data.session', null)
            ->assertJsonPath('data.students', [['student_id' => $student->id, 'status' => null]]);

        $this->assertDatabaseCount('course_sessions', 0);
    }

    public function test_marking_a_day_creates_its_class_once_and_changes_the_status(): void
    {
        Carbon::setTestNow('2026-11-30 12:00:00');

        $teacher = $this->createUserWithRole('teacher');
        $course = $this->courseFor($teacher);
        CourseScheduleSlot::factory()->create([
            'course_id' => $course->id,
            'weekday' => 3,
            'starts_at' => '18:00:00',
            'ends_at' => '19:30:00',
        ]);
        $student = $this->enroll($course);

        $this->actingAs($teacher);

        $url = route('panel.v1.courses.attendance.update', $course);

        $this->putJson($url, ['date' => '2026-11-18', 'student_id' => $student->id, 'status' => 'present'])
            ->assertOk()
            ->assertJsonPath('data.student_id', $student->id)
            ->assertJsonPath('data.status', 'present');

        $this->putJson($url, ['date' => '2026-11-18', 'student_id' => $student->id, 'status' => 'absent'])
            ->assertOk()
            ->assertJsonPath('data.status', 'absent');

        $this->assertDatabaseCount('course_sessions', 1);
        $session = CourseSession::query()->sole();
        $this->assertSame($course->id, (int) $session->course_id);
        $this->assertSame('2026-11-18', $session->session_date->toDateString());
        $this->assertStringStartsWith('18:00', (string) $session->starts_at);
        $this->assertStringStartsWith('19:30', (string) $session->ends_at);

        $this->assertDatabaseCount('attendances', 1);
        $this->assertDatabaseHas('attendances', [
            'course_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => 'absent',
        ]);

        $this->getJson(route('panel.v1.courses.students.attendance', [$course, $student, 'month' => '2026-11']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.session_date', '2026-11-18')
            ->assertJsonPath('data.0.status', 'absent');
    }

    public function test_marking_a_day_reuses_its_existing_class(): void
    {
        $admin = $this->createUserWithRole('admin');
        $course = $this->courseFor($admin);
        $session = CourseSession::factory()->create(['course_id' => $course->id, 'session_date' => '2026-11-18']);
        $student = $this->enroll($course);

        $this->actingAs($admin);

        $this->putJson(route('panel.v1.courses.attendance.update', $course), [
            'date' => '2026-11-18',
            'student_id' => $student->id,
            'status' => 'present',
        ])->assertOk()->assertJsonPath('data.session_id', $session->id);

        $this->assertDatabaseCount('course_sessions', 1);
    }

    public function test_attendance_validation(): void
    {
        Carbon::setTestNow('2026-11-30 12:00:00');

        $admin = $this->createUserWithRole('admin');
        $course = $this->courseFor($admin);
        $notEnrolled = Student::factory()->create();
        $withdrawn = $this->enroll($course, [], EnrollmentStatus::Withdrawn);
        $enrolled = $this->enroll($course);

        $this->actingAs($admin);

        $url = route('panel.v1.courses.attendance.update', $course);

        $this->putJson($url, [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date', 'student_id', 'status']);

        $this->putJson($url, ['date' => '18/11/2026', 'student_id' => $enrolled->id, 'status' => 'present'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date']);

        $this->putJson($url, ['date' => '2026-12-01', 'student_id' => $enrolled->id, 'status' => 'present'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date' => 'No se puede marcar asistencia en una fecha futura.']);

        $this->putJson($url, ['date' => '2026-11-18', 'student_id' => $notEnrolled->id, 'status' => 'present'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['student_id' => 'El alumno no está inscrito en este curso.']);

        $this->putJson($url, ['date' => '2026-11-18', 'student_id' => $withdrawn->id, 'status' => 'present'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['student_id']);

        $this->putJson($url, ['date' => '2026-11-18', 'student_id' => $enrolled->id, 'status' => 'sleeping'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->getJson(route('panel.v1.courses.attendance.show', $course))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date']);

        $this->assertDatabaseCount('course_sessions', 0);
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_student_attendance_history_of_a_month(): void
    {
        $admin = $this->createUserWithRole('admin');
        $course = $this->courseFor($admin);
        $student = $this->enroll($course);
        $first = CourseSession::factory()->create(['course_id' => $course->id, 'session_date' => '2026-11-03']);
        $second = CourseSession::factory()->create(['course_id' => $course->id, 'session_date' => '2026-11-17']);
        CourseSession::factory()->create(['course_id' => $course->id, 'session_date' => '2026-12-01']);
        Attendance::query()->create([
            'course_session_id' => $second->id,
            'student_id' => $student->id,
            'status' => AttendanceStatus::Present,
        ]);

        $this->actingAs($admin);

        $this->getJson(route('panel.v1.courses.students.attendance', [$course, $student, 'month' => '2026-11']))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $first->id)
            ->assertJsonPath('data.0.session_date', '2026-11-03')
            ->assertJsonPath('data.0.status', null)
            ->assertJsonPath('data.1.id', $second->id)
            ->assertJsonPath('data.1.status', 'present');
    }

    public function test_student_attendance_history_requires_an_enrolled_student_and_valid_month(): void
    {
        $admin = $this->createUserWithRole('admin');
        $course = $this->courseFor($admin);
        $student = $this->enroll($course);

        $this->actingAs($admin);

        $this->getJson(route('panel.v1.courses.students.attendance', [$course, Student::factory()->create()]))
            ->assertNotFound();

        $this->getJson(route('panel.v1.courses.students.attendance', [$course, $student, 'month' => '2026-13']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['month']);
    }

    public function test_progress_lists_figures_of_the_current_level_with_coverage(): void
    {
        $admin = $this->createUserWithRole('admin');
        $course = $this->courseFor($admin);
        $second = LevelContent::factory()->create(['level_id' => $course->level_id, 'name' => 'Dile que no', 'sort_order' => 2]);
        $first = LevelContent::factory()->create([
            'level_id' => $course->level_id,
            'name' => 'Guapea',
            'sort_order' => 1,
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]);
        LevelContent::factory()->create();
        CourseLevelContentProgress::query()->create([
            'course_id' => $course->id,
            'level_content_id' => $second->id,
            'completed_at' => now(),
        ]);

        $this->actingAs($admin);

        $this->getJson(route('panel.v1.courses.progress.show', $course))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0', [
                'id' => $first->id,
                'name' => 'Guapea',
                'sort_order' => 1,
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'covered' => false,
            ])
            ->assertJsonPath('data.1.id', $second->id)
            ->assertJsonPath('data.1.covered', true);
    }

    public function test_figure_can_be_marked_and_unmarked(): void
    {
        $staff = $this->createUserWithRole('staff');
        $course = $this->courseFor($staff);
        $figure = LevelContent::factory()->create(['level_id' => $course->level_id]);

        $this->actingAs($staff);

        $url = route('panel.v1.courses.progress.update', $course);

        $this->putJson($url, ['level_content_id' => $figure->id, 'covered' => true])
            ->assertOk()
            ->assertJsonPath('data.id', $figure->id)
            ->assertJsonPath('data.covered', true);

        $this->putJson($url, ['level_content_id' => $figure->id, 'covered' => true])->assertOk();

        $this->assertDatabaseCount('course_level_content_progress', 1);

        $this->putJson($url, ['level_content_id' => $figure->id, 'covered' => false])
            ->assertOk()
            ->assertJsonPath('data.covered', false);

        $this->assertDatabaseMissing('course_level_content_progress', [
            'course_id' => $course->id,
            'level_content_id' => $figure->id,
        ]);
    }

    public function test_progress_validation(): void
    {
        $admin = $this->createUserWithRole('admin');
        $course = $this->courseFor($admin);
        $otherLevelFigure = LevelContent::factory()->create();

        $this->actingAs($admin);

        $url = route('panel.v1.courses.progress.update', $course);

        $this->putJson($url, [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['level_content_id', 'covered']);

        $this->putJson($url, ['level_content_id' => $otherLevelFigure->id, 'covered' => true])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['level_content_id' => 'La figura no pertenece al nivel actual del curso.']);

        $this->assertDatabaseCount('course_level_content_progress', 0);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function courseFor(User $user, array $attributes = []): Course
    {
        return Course::factory()->create([
            'company_id' => $user->company_id,
            'user_id' => $user->id,
            ...$attributes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $studentAttributes
     */
    private function enroll(
        Course $course,
        array $studentAttributes = [],
        EnrollmentStatus $status = EnrollmentStatus::Active,
    ): Student {
        $student = Student::factory()->create($studentAttributes);

        Enrollment::factory()->create([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => $status,
        ]);

        return $student;
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  list<int>  $expectedIds
     */
    private function assertCourseIds(array $query, array $expectedIds): void
    {
        $ids = $this->getJson(route('panel.v1.courses.index', $query))
            ->assertOk()
            ->json('data.*.id');

        $this->assertEqualsCanonicalizing($expectedIds, $ids, 'Filtros: '.json_encode($query));
    }
}
