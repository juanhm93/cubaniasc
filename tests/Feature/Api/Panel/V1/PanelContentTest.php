<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Panel\V1;

use App\Models\DanceType;
use App\Models\Level;
use App\Models\LevelContent;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PanelContentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function rolesWithContent(): array
    {
        return [
            'admin' => ['admin'],
            'teacher' => ['teacher'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rolesWithoutContent(): array
    {
        return [
            'admin_staff' => ['admin_staff'],
            'staff' => ['staff'],
        ];
    }

    #[DataProvider('rolesWithContent')]
    public function test_roles_with_content_can_read_the_catalog(string $slug): void
    {
        [$danceType, $level] = $this->catalog();

        $this->actingAs($this->createUserWithRole($slug));

        foreach ($this->readUrls($danceType, $level) as $url) {
            $this->getJson($url)->assertOk();
        }
    }

    #[DataProvider('rolesWithoutContent')]
    public function test_roles_without_content_are_forbidden(string $slug): void
    {
        [$danceType, $level] = $this->catalog();

        $this->actingAs($this->createUserWithRole($slug));

        foreach ($this->readUrls($danceType, $level) as $url) {
            $this->getJson($url)->assertForbidden();
        }

        $this->postJson(route('panel.v1.dance-types.store'), ['name' => 'Bachata'])->assertForbidden();
    }

    public function test_token_needs_the_content_ability(): void
    {
        $user = $this->createUserWithRole('teacher');

        $this->withToken($user->createToken('integration', ['panel', 'courses'])->plainTextToken)
            ->getJson(route('panel.v1.dance-types.index'))
            ->assertForbidden();
    }

    public function test_token_with_the_content_ability_can_read_and_write(): void
    {
        $user = $this->createUserWithRole('teacher');
        $token = $user->createToken('integration', ['panel', 'content'])->plainTextToken;

        $this->withToken($token)
            ->getJson(route('panel.v1.dance-types.index'))
            ->assertOk();

        $this->withToken($token)
            ->postJson(route('panel.v1.dance-types.store'), ['name' => 'Bachata'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Bachata');
    }

    public function test_token_with_the_content_ability_never_exceeds_the_role(): void
    {
        $user = $this->createUserWithRole('staff');

        $this->withToken($user->createToken('integration', ['panel', 'content'])->plainTextToken)
            ->getJson(route('panel.v1.dance-types.index'))
            ->assertForbidden();
    }

    public function test_student_token_is_forbidden(): void
    {
        $student = Student::factory()->create();

        $this->withToken($student->createToken('student', ['app'])->plainTextToken)
            ->getJson(route('panel.v1.dance-types.index'))
            ->assertForbidden();
    }

    public function test_guest_is_unauthorized(): void
    {
        $this->getJson(route('panel.v1.dance-types.index'))->assertUnauthorized();
    }

    public function test_index_lists_dance_types_in_order_with_their_counts(): void
    {
        $bachata = DanceType::factory()->create(['name' => 'Bachata', 'sort_order' => 2]);
        $salsa = DanceType::factory()->create(['name' => 'Salsa Casino', 'sort_order' => 1]);
        $emptyLevel = Level::factory()->for($salsa)->create();
        $filledLevel = Level::factory()->for($salsa)->create();
        LevelContent::factory()->for($filledLevel)->create([
            'video_url' => 'https://www.youtube.com/watch?v=s4DT0BFxDEk',
            'description' => 'Giro con salida a la derecha',
        ]);
        LevelContent::factory()->for($filledLevel)->create([
            'video_url' => null,
            'description' => 'Sin video todavía',
        ]);
        LevelContent::factory()->for($filledLevel)->create([
            'video_url' => 'https://www.youtube.com/watch?v=s4DT0BFxDEk',
            'description' => null,
        ]);
        LevelContent::factory()->for($emptyLevel)->create()->delete();

        $this->actingAs($this->createUserWithRole('teacher'))
            ->getJson(route('panel.v1.dance-types.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $salsa->id)
            ->assertJsonPath('data.0.name', 'Salsa Casino')
            ->assertJsonPath('data.0.levels_count', 2)
            ->assertJsonPath('data.0.figures_count', 3)
            ->assertJsonPath('data.0.empty_levels_count', 1)
            ->assertJsonPath('data.0.figures_without_video_count', 1)
            ->assertJsonPath('data.0.figures_without_description_count', 1)
            ->assertJsonPath('data.1.id', $bachata->id)
            ->assertJsonPath('data.1.levels_count', 0)
            ->assertJsonMissingPath('data.0.levels');
    }

    public function test_a_figure_with_only_its_own_mp4_does_not_count_as_missing_video(): void
    {
        $danceType = DanceType::factory()->create();
        $level = Level::factory()->for($danceType)->create();
        LevelContent::factory()->for($level)->withVideoFile()->create(['video_url' => null]);
        LevelContent::factory()->for($level)->create(['video_url' => '']);

        $this->actingAs($this->createUserWithRole('teacher'))
            ->getJson(route('panel.v1.dance-types.index'))
            ->assertOk()
            ->assertJsonPath('data.0.figures_count', 2)
            ->assertJsonPath('data.0.figures_without_video_count', 1);
    }

    public function test_show_returns_the_dance_type_with_its_levels_and_figures_in_order(): void
    {
        $danceType = DanceType::factory()->create(['name' => 'Salsa Casino']);
        $second = Level::factory()->for($danceType)->create(['name' => 'Básico 2', 'sort_order' => 2]);
        $first = Level::factory()->for($danceType)->create(['name' => 'Básico 1', 'sort_order' => 1]);
        LevelContent::factory()->for($first)->create(['name' => 'Enchufla', 'sort_order' => 2]);
        LevelContent::factory()->for($first)->create(['name' => 'Ángulos', 'sort_order' => 1]);

        $this->actingAs($this->createUserWithRole('teacher'))
            ->getJson(route('panel.v1.dance-types.show', $danceType))
            ->assertOk()
            ->assertJsonPath('data.name', 'Salsa Casino')
            ->assertJsonPath('data.levels_count', 2)
            ->assertJsonPath('data.figures_count', 2)
            ->assertJsonCount(2, 'data.levels')
            ->assertJsonPath('data.levels.0.id', $first->id)
            ->assertJsonPath('data.levels.1.id', $second->id)
            ->assertJsonPath('data.levels.0.level_contents.0.name', 'Ángulos')
            ->assertJsonPath('data.levels.0.level_contents.1.name', 'Enchufla')
            ->assertJsonPath('data.levels.1.level_contents', []);
    }

    public function test_level_returns_its_dance_type_and_figures_without_the_object_key(): void
    {
        $danceType = DanceType::factory()->create(['name' => 'Salsa Casino']);
        $level = Level::factory()->for($danceType)->create(['name' => 'Básico 1']);
        $figure = LevelContent::factory()->for($level)->withVideoFile()->create([
            'video_url' => 'https://www.youtube.com/watch?v=s4DT0BFxDEk',
            'video_file_size_bytes' => 48211234,
            'video_file_duration_seconds' => 74,
            'video_file_version' => 3,
        ]);

        $this->actingAs($this->createUserWithRole('teacher'))
            ->getJson(route('panel.v1.dance-types.levels.show', ['danceType' => $danceType, 'level' => $level]))
            ->assertOk()
            ->assertJsonPath('data.id', $level->id)
            ->assertJsonPath('data.name', 'Básico 1')
            ->assertJsonPath('data.dance_type', ['id' => $danceType->id, 'name' => 'Salsa Casino'])
            ->assertJsonPath('data.level_contents.0.id', $figure->id)
            ->assertJsonPath('data.level_contents.0.video_url', 'https://www.youtube.com/watch?v=s4DT0BFxDEk')
            ->assertJsonPath('data.level_contents.0.video_file.available', true)
            ->assertJsonPath('data.level_contents.0.video_file.linked', false)
            ->assertJsonPath('data.level_contents.0.video_file.size_bytes', 48211234)
            ->assertJsonPath('data.level_contents.0.video_file.duration_seconds', 74)
            ->assertJsonPath('data.level_contents.0.video_file.version', 3)
            ->assertJsonMissingPath('data.level_contents.0.video_file_path');
    }

    public function test_level_of_another_dance_type_is_not_found(): void
    {
        $salsa = DanceType::factory()->create();
        $level = Level::factory()->for(DanceType::factory())->create();

        $this->actingAs($this->createUserWithRole('admin'))
            ->getJson(route('panel.v1.dance-types.levels.show', ['danceType' => $salsa, 'level' => $level]))
            ->assertNotFound();
    }

    /**
     * @return array{DanceType, Level}
     */
    private function catalog(): array
    {
        $danceType = DanceType::factory()->create();
        $level = Level::factory()->for($danceType)->create();

        return [$danceType, $level];
    }

    /**
     * @return list<string>
     */
    private function readUrls(DanceType $danceType, Level $level): array
    {
        return [
            route('panel.v1.dance-types.index'),
            route('panel.v1.dance-types.show', $danceType),
            route('panel.v1.dance-types.levels.show', ['danceType' => $danceType, 'level' => $level]),
        ];
    }
}
