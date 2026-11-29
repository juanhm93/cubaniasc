<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Panel\V1;

use App\Models\Company;
use App\Models\Course;
use App\Models\DanceType;
use App\Models\Level;
use App\Models\Place;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PanelOptionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_places_only_include_the_users_company(): void
    {
        $company = Company::factory()->create();
        $user = $this->createUserWithRole('staff', ['company_id' => $company->id]);
        $ownPlace = Place::factory()->for($company)->create(['name' => 'Sala Habana']);
        Place::factory()->create(['name' => 'Sala Ajena']);

        $this->actingAs($user)
            ->getJson(route('panel.v1.options.places'))
            ->assertOk()
            ->assertExactJson(['data' => [['id' => $ownPlace->id, 'name' => 'Sala Habana']]]);
    }

    public function test_teachers_only_include_the_users_company(): void
    {
        $company = Company::factory()->create();
        $user = $this->createUserWithRole('teacher', ['company_id' => $company->id, 'name' => 'Ana Profe']);
        User::factory()->create(['name' => 'Otro Profe']);

        $this->actingAs($user)
            ->getJson(route('panel.v1.options.teachers'))
            ->assertOk()
            ->assertExactJson(['data' => [['id' => $user->id, 'name' => 'Ana Profe']]]);
    }

    public function test_levels_include_dance_type_label(): void
    {
        $danceType = DanceType::factory()->create(['name' => 'Casino']);
        $level = Level::factory()->for($danceType)->create(['name' => 'Básico']);

        $this->actingAs($this->createUserWithRole('teacher'))
            ->getJson(route('panel.v1.options.levels'))
            ->assertOk()
            ->assertJsonPath('data.0.id', $level->id)
            ->assertJsonPath('data.0.label', 'Casino — Básico')
            ->assertJsonPath('data.0.dance_type.name', 'Casino');
    }

    public function test_courses_only_include_the_users_company(): void
    {
        $company = Company::factory()->create();
        $level = Level::factory()->create(['name' => 'Intermedio']);
        $course = Course::factory()->for($company)->for($level)->create();
        Course::factory()->create();

        $this->actingAs($this->createUserWithRole('admin_staff', ['company_id' => $company->id]))
            ->getJson(route('panel.v1.options.courses'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $course->id)
            ->assertJsonPath('data.0.label', 'Intermedio');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function optionRoutes(): array
    {
        return [
            'places' => ['panel.v1.options.places'],
            'teachers' => ['panel.v1.options.teachers'],
            'levels' => ['panel.v1.options.levels'],
            'courses' => ['panel.v1.options.courses'],
        ];
    }

    #[DataProvider('optionRoutes')]
    public function test_role_without_panel_abilities_is_forbidden(string $routeName): void
    {
        $this->actingAs($this->createUserWithRole('visitor'))
            ->getJson(route($routeName))
            ->assertForbidden();
    }

    public function test_token_needs_the_section_ability(): void
    {
        $user = $this->createUserWithRole('staff');
        $panelOnly = $user->createToken('integration', ['panel'])->plainTextToken;

        $this->withToken($panelOnly)
            ->getJson(route('panel.v1.options.places'))
            ->assertForbidden();
    }

    public function test_token_with_the_section_ability_is_accepted(): void
    {
        $user = $this->createUserWithRole('staff');
        $token = $user->createToken('integration', ['panel', 'courses'])->plainTextToken;

        $this->withToken($token)
            ->getJson(route('panel.v1.options.places'))
            ->assertOk();
    }

    public function test_token_cannot_grant_more_than_the_role_allows(): void
    {
        $user = $this->createUserWithRole('staff');
        $token = $user->createToken('integration', ['panel', 'payments', 'students'])->plainTextToken;

        $this->withToken($token)
            ->getJson(route('panel.v1.options.courses'))
            ->assertForbidden();
    }
}
