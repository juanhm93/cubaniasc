<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Panel\V1;

use App\Models\OneTimeSession;
use App\Models\OneTimeSessionAttendee;
use App\Models\Place;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PanelOneTimeSessionsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function rolesWithOneTimeSessions(): array
    {
        return [
            'admin' => ['admin'],
            'admin_staff' => ['admin_staff'],
            'teacher' => ['teacher'],
            'staff' => ['staff'],
        ];
    }

    #[DataProvider('rolesWithOneTimeSessions')]
    public function test_roles_with_one_time_sessions_can_list_them(string $slug): void
    {
        $this->actingAs($this->createUserWithRole($slug));

        $this->getJson(route('panel.v1.one-time-sessions.index'))->assertOk();
    }

    public function test_role_without_one_time_sessions_is_forbidden(): void
    {
        $this->actingAs($this->createUserWithRole('visitor'));

        $this->getJson(route('panel.v1.one-time-sessions.index'))->assertForbidden();
    }

    public function test_token_needs_the_one_time_sessions_ability(): void
    {
        $user = $this->createUserWithRole('admin');
        $token = $user->createToken('integration', ['panel', 'payments'])->plainTextToken;

        $this->withToken($token)->getJson(route('panel.v1.one-time-sessions.index'))->assertForbidden();
    }

    public function test_token_with_the_one_time_sessions_ability_is_accepted(): void
    {
        $user = $this->createUserWithRole('staff');

        $this->withToken($user->createToken('integration', ['panel', 'oneTimeSessions'])->plainTextToken)
            ->getJson(route('panel.v1.one-time-sessions.index'))
            ->assertOk();
    }

    public function test_student_token_is_forbidden(): void
    {
        $student = Student::factory()->create();

        $this->withToken($student->createToken('student', ['app'])->plainTextToken)
            ->getJson(route('panel.v1.one-time-sessions.index'))
            ->assertForbidden();
    }

    public function test_rows_only_include_sessions_of_the_user_company_newest_start_first(): void
    {
        $admin = $this->createUserWithRole('admin');
        $teacher = User::factory()->create(['company_id' => $admin->company_id, 'name' => 'Yoel Profe']);
        $place = Place::factory()->create(['company_id' => $admin->company_id, 'name' => 'Sala Habana']);

        $older = $this->sessionFor($admin, [
            'name' => 'Taller de Rueda',
            'type' => 'workshop',
            'starts_at' => now()->subDays(10),
            'ends_at' => now()->subDays(10)->addHours(2),
            'price' => 25,
            'capacity' => 30,
            'place_id' => $place->id,
            'user_id' => $teacher->id,
        ]);
        $newer = $this->sessionFor($admin, ['starts_at' => now()->subDay(), 'type' => 'event']);
        OneTimeSessionAttendee::query()->create(['one_time_session_id' => $older->id, 'name' => 'Ana']);
        OneTimeSessionAttendee::query()->create(['one_time_session_id' => $older->id, 'name' => 'Luis']);
        OneTimeSession::factory()->create();

        $this->actingAs($admin);

        $this->getJson(route('panel.v1.one-time-sessions.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.0.type', 'event')
            ->assertJsonPath('data.1.id', $older->id)
            ->assertJsonPath('data.1.name', 'Taller de Rueda')
            ->assertJsonPath('data.1.type', 'workshop')
            ->assertJsonPath('data.1.price', '25.00')
            ->assertJsonPath('data.1.capacity', 30)
            ->assertJsonPath('data.1.is_active', true)
            ->assertJsonPath('data.1.place_name', 'Sala Habana')
            ->assertJsonPath('data.1.teacher_name', 'Yoel Profe')
            ->assertJsonPath('data.1.attendees_count', 2);
    }

    public function test_rows_are_paginated(): void
    {
        $admin = $this->createUserWithRole('admin');
        OneTimeSession::factory()->count(25)->create(['company_id' => $admin->company_id]);

        $this->actingAs($admin);

        $this->getJson(route('panel.v1.one-time-sessions.index'))
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.last_page', 2);

        $this->getJson(route('panel.v1.one-time-sessions.index', ['page' => 2]))
            ->assertOk()
            ->assertJsonCount(5, 'data');
    }

    public function test_rows_can_be_filtered_by_type_status_and_search(): void
    {
        $admin = $this->createUserWithRole('admin');
        $workshop = $this->sessionFor($admin, ['type' => 'workshop', 'name' => 'Taller de Son']);
        $event = $this->sessionFor($admin, ['type' => 'event', 'name' => 'Fiesta de Casino']);
        $inactive = $this->sessionFor($admin, ['type' => 'private_class', 'name' => 'Clase de Ana', 'is_active' => false]);

        $this->actingAs($admin);

        $this->assertRowIds(['type' => 'workshop'], [$workshop->id]);
        $this->assertRowIds(['is_active' => 0], [$inactive->id]);
        $this->assertRowIds(['is_active' => 1], [$workshop->id, $event->id]);
        $this->assertRowIds(['is_active' => 1, 'type' => 'event'], [$event->id]);
        $this->assertRowIds(['search' => 'taller'], [$workshop->id]);
        $this->assertRowIds(['search' => 'casino'], [$event->id]);
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->actingAs($this->createUserWithRole('admin'));

        $this->getJson(route('panel.v1.one-time-sessions.index', [
            'type' => 'concert',
            'is_active' => 'maybe',
            'per_page' => 500,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['type', 'is_active', 'per_page']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function sessionFor(User $user, array $attributes = []): OneTimeSession
    {
        return OneTimeSession::factory()->create([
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
        $ids = $this->getJson(route('panel.v1.one-time-sessions.index', $query))
            ->assertOk()
            ->json('data.*.id');

        $this->assertEqualsCanonicalizing($expectedIds, $ids, 'Filtros: '.json_encode($query));
    }
}
