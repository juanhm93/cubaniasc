<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Panel\V1;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Level;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PanelStudentsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function studentRoles(): array
    {
        return [
            'admin' => ['admin'],
            'admin_staff' => ['admin_staff'],
        ];
    }

    #[DataProvider('studentRoles')]
    public function test_student_roles_can_list_enrollments_and_read_a_student(string $slug): void
    {
        $student = Student::factory()->create();

        $this->actingAs($this->createUserWithRole($slug));

        $this->getJson(route('panel.v1.enrollments.index'))->assertOk();
        $this->getJson(route('panel.v1.students.show', $student))->assertOk();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rolesWithoutStudents(): array
    {
        return [
            'teacher' => ['teacher'],
            'staff' => ['staff'],
        ];
    }

    #[DataProvider('rolesWithoutStudents')]
    public function test_roles_without_students_are_forbidden(string $slug): void
    {
        $student = Student::factory()->create();

        $this->actingAs($this->createUserWithRole($slug));

        $this->getJson(route('panel.v1.enrollments.index'))->assertForbidden();
        $this->getJson(route('panel.v1.students.show', $student))->assertForbidden();
    }

    public function test_token_needs_the_students_ability(): void
    {
        $user = $this->createUserWithRole('admin');
        $student = Student::factory()->create();
        $token = $user->createToken('integration', ['panel', 'payments'])->plainTextToken;

        $this->withToken($token)->getJson(route('panel.v1.enrollments.index'))->assertForbidden();
        $this->withToken($token)->getJson(route('panel.v1.students.show', $student))->assertForbidden();
    }

    public function test_token_with_the_students_ability_is_accepted(): void
    {
        $user = $this->createUserWithRole('admin_staff');

        $this->withToken($user->createToken('integration', ['panel', 'students'])->plainTextToken)
            ->getJson(route('panel.v1.enrollments.index'))
            ->assertOk();
    }

    public function test_student_token_is_forbidden(): void
    {
        $student = Student::factory()->create();

        $this->withToken($student->createToken('student', ['app'])->plainTextToken)
            ->getJson(route('panel.v1.students.show', $student))
            ->assertForbidden();
    }

    public function test_rows_only_include_courses_of_the_user_company_newest_first(): void
    {
        $admin = $this->createUserWithRole('admin');
        $level = Level::factory()->create(['name' => 'Casino Básico']);
        $course = $this->courseFor($admin, ['level_id' => $level->id]);
        $older = Enrollment::factory()->for($course)->for(Student::factory()->state([
            'name' => 'Ana Pérez',
            'email' => 'ana@example.com',
        ]))->create();
        $newer = Enrollment::factory()->for($course)->create(['status' => EnrollmentStatus::Withdrawn]);
        Enrollment::factory()->create();

        $this->actingAs($admin);

        $this->getJson(route('panel.v1.enrollments.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.0.status', 'withdrawn')
            ->assertJsonPath('data.1.id', $older->id)
            ->assertJsonPath('data.1.student_id', $older->student_id)
            ->assertJsonPath('data.1.student_name', 'Ana Pérez')
            ->assertJsonPath('data.1.student_email', 'ana@example.com')
            ->assertJsonPath('data.1.course_id', $course->id)
            ->assertJsonPath('data.1.course_label', 'Casino Básico')
            ->assertJsonPath('data.1.level_name', 'Casino Básico')
            ->assertJsonPath('data.1.status', 'active');
    }

    public function test_rows_are_paginated(): void
    {
        $admin = $this->createUserWithRole('admin');
        Enrollment::factory()->count(25)->for($this->courseFor($admin))->create();

        $this->actingAs($admin);

        $this->getJson(route('panel.v1.enrollments.index'))
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.last_page', 2);

        $this->getJson(route('panel.v1.enrollments.index', ['page' => 2]))
            ->assertOk()
            ->assertJsonCount(5, 'data');
    }

    public function test_rows_can_be_filtered_by_course_level_status_and_search(): void
    {
        $admin = $this->createUserWithRole('admin');
        $level = Level::factory()->create();
        $courseA = $this->courseFor($admin, ['level_id' => $level->id]);
        $courseB = $this->courseFor($admin);

        $ana = Enrollment::factory()->for($courseA)->for(Student::factory()->state(['name' => 'Ana Pérez']))->create();
        $completed = Enrollment::factory()->for($courseB)->create(['status' => EnrollmentStatus::Completed]);
        $active = Enrollment::factory()->for($courseB)->for(Student::factory()->state(['email' => 'luis@example.com']))->create();

        $this->actingAs($admin);

        $this->assertRowIds(['course_id' => $courseA->id], [$ana->id]);
        $this->assertRowIds(['level_id' => $level->id], [$ana->id]);
        $this->assertRowIds(['status' => 'inactive'], [$completed->id]);
        $this->assertRowIds(['status' => 'active', 'course_id' => $courseB->id], [$active->id]);
        $this->assertRowIds(['search' => 'ana pé'], [$ana->id]);
        $this->assertRowIds(['search' => 'luis@'], [$active->id]);
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->actingAs($this->createUserWithRole('admin'));

        $this->getJson(route('panel.v1.enrollments.index', [
            'status' => 'withdrawn',
            'course_id' => 'abc',
            'per_page' => 500,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status', 'course_id', 'per_page']);
    }

    public function test_student_profile_includes_its_enrollments(): void
    {
        $admin = $this->createUserWithRole('admin');
        $student = Student::factory()->create([
            'name' => 'Ana Pérez',
            'dni' => 'V-12345678',
            'birthday' => '1990-05-04',
        ]);
        $level = Level::factory()->create(['name' => 'Casino Intermedio']);
        $enrollment = Enrollment::factory()
            ->for($student)
            ->for($this->courseFor($admin, ['level_id' => $level->id]))
            ->create(['status' => EnrollmentStatus::Completed]);

        $this->actingAs($admin);

        $this->getJson(route('panel.v1.students.show', $student))
            ->assertOk()
            ->assertJsonPath('data.id', $student->id)
            ->assertJsonPath('data.name', 'Ana Pérez')
            ->assertJsonPath('data.dni', 'V-12345678')
            ->assertJsonPath('data.birthday', '1990-05-04')
            ->assertJsonCount(1, 'data.enrollments')
            ->assertJsonPath('data.enrollments.0.id', $enrollment->id)
            ->assertJsonPath('data.enrollments.0.course_label', 'Casino Intermedio')
            ->assertJsonPath('data.enrollments.0.status', 'completed');
    }

    public function test_soft_deleted_student_is_not_found(): void
    {
        $student = Student::factory()->create();
        $student->delete();

        $this->actingAs($this->createUserWithRole('admin'));

        $this->getJson(route('panel.v1.students.show', $student))->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function courseFor(User $user, array $attributes = []): Course
    {
        return Course::factory()->create([
            'company_id' => $user->company_id,
            ...$attributes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  list<int>  $expectedIds
     */
    private function assertRowIds(array $query, array $expectedIds): void
    {
        $ids = $this->getJson(route('panel.v1.enrollments.index', $query))
            ->assertOk()
            ->json('data.*.id');

        $this->assertEqualsCanonicalizing($expectedIds, $ids, 'Filtros: '.json_encode($query));
    }
}
