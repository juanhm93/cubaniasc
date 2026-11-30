<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OneTimeSessionIndexTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guest_cannot_view_special_classes_index(): void
    {
        $this->get(route('admin.one-time-sessions.index'))->assertRedirect();
    }

    public function test_index_renders_the_shell_with_the_url_filters(): void
    {
        $this->actingAs($this->createUserWithRole('staff'));

        $this->get(route('admin.one-time-sessions.index', ['type' => 'workshop', 'is_active' => '1', 'search' => 'son']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/one-time-sessions/index')
                ->where('filters.type', 'workshop')
                ->where('filters.is_active', '1')
                ->where('filters.search', 'son')
                ->missing('sessions'));
    }

    public function test_role_without_one_time_sessions_cannot_view_the_index(): void
    {
        $this->actingAs($this->createUserWithRole('visitor'));

        $this->get(route('admin.one-time-sessions.index'))->assertForbidden();
    }

    public function test_admin_can_view_special_class_create_form(): void
    {
        $this->actingAs($this->createUserWithRole('admin'));

        $this->get(route('admin.one-time-sessions.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/one-time-sessions/create')
                ->missing('places')
                ->missing('teachers'));
    }

    public function test_admin_can_store_special_class(): void
    {
        $role = Role::factory()->create(['slug' => 'admin']);
        $company = Company::factory()->create();
        $admin = User::factory()->create([
            'status' => 'active',
            'company_id' => $company->id,
            'role_id' => $role->id,
        ]);

        $teacher = User::factory()->create([
            'company_id' => $company->id,
        ]);

        $this->actingAs($admin);

        $this->post(route('admin.one-time-sessions.store'), [
            'type' => 'workshop',
            'name' => 'Taller de Bachata',
            'description' => 'Clase especial de una sola oportunidad',
            'price' => 25,
            'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDay()->addHours(2)->format('Y-m-d H:i:s'),
            'capacity' => 30,
            'user_id' => $teacher->id,
            'is_active' => true,
            'notes' => 'Traer hidratación',
        ])->assertRedirect(route('admin.one-time-sessions.index'));

        $this->assertDatabaseHas('one_time_sessions', [
            'company_id' => $company->id,
            'type' => 'workshop',
            'name' => 'Taller de Bachata',
            'user_id' => $teacher->id,
            'is_active' => 1,
        ]);
    }
}
