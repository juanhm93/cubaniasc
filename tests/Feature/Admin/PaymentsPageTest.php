<?php

namespace Tests\Feature\Admin;

use App\Models\Enrollment;
use App\Models\PreRegistration;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PaymentsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_admin_can_view_payments_page(): void
    {
        $role = Role::factory()->create(['slug' => 'admin', 'name' => 'Admin']);
        $admin = User::factory()->create([
            'status' => 'active',
            'role_id' => $role->id,
        ]);

        Enrollment::factory()->create();

        $this->actingAs($admin);

        $this->get(route('admin.payments.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/payments')
                ->has('calendarMonths')
                ->has('calendarYears')
                ->has('selectedMonth')
                ->missing('rows')
                ->missing('preRegistrations')
                ->where('selectedTab', 'alumnos')
                ->where('highlightedPreRegistrationId', null));
    }

    public function test_notification_link_opens_the_pre_registration_tab_filtered(): void
    {
        $role = Role::factory()->create(['slug' => 'admin', 'name' => 'Admin']);
        $admin = User::factory()->create([
            'status' => 'active',
            'role_id' => $role->id,
        ]);

        $pre = PreRegistration::factory()->create();

        $this->actingAs($admin);

        $this->get(route('admin.payments.index', [
            'tab' => 'mas',
            'preRegistration' => $pre->id,
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/payments')
                ->where('selectedTab', 'mas')
                ->where('highlightedPreRegistrationId', $pre->id));
    }

    public function test_an_unknown_tab_falls_back_to_the_students_tab(): void
    {
        $role = Role::factory()->create(['slug' => 'admin', 'name' => 'Admin']);
        $admin = User::factory()->create([
            'status' => 'active',
            'role_id' => $role->id,
        ]);

        $this->actingAs($admin);

        $this->get(route('admin.payments.index', ['tab' => 'basura', 'preRegistration' => 'abc']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('selectedTab', 'alumnos')
                ->where('highlightedPreRegistrationId', null));
    }

    public function test_non_admin_cannot_view_payments_page(): void
    {
        $role = Role::factory()->create(['slug' => 'teacher', 'name' => 'Teacher']);
        $user = User::factory()->create([
            'status' => 'active',
            'role_id' => $role->id,
        ]);

        $this->actingAs($user);

        $this->get(route('admin.payments.index'))->assertForbidden();
    }

    public function test_admin_can_view_student_detail(): void
    {
        $role = Role::factory()->create(['slug' => 'admin']);
        $admin = User::factory()->create([
            'status' => 'active',
            'role_id' => $role->id,
        ]);

        $enrollment = Enrollment::factory()->create();

        $this->actingAs($admin);

        $this->get(route('admin.students.show', ['student' => $enrollment->student_id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/students/show')
                ->where('studentId', $enrollment->student_id)
                ->where('canUpdateEmail', true));
    }
}
