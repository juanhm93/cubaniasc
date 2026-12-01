<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Panel\V1;

use App\Models\DanceType;
use App\Models\Level;
use App\Models\RecommendedSong;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PanelRecommendedSongsTest extends TestCase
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
    public function test_roles_with_content_can_list_songs(string $slug): void
    {
        $this->actingAs($this->createUserWithRole($slug));

        $this->getJson(route('panel.v1.recommended-songs.index'))->assertOk();
    }

    #[DataProvider('rolesWithoutContent')]
    public function test_roles_without_content_are_forbidden(string $slug): void
    {
        $this->actingAs($this->createUserWithRole($slug));

        $this->getJson(route('panel.v1.recommended-songs.index'))->assertForbidden();
    }

    public function test_token_needs_the_content_ability(): void
    {
        $user = $this->createUserWithRole('admin');
        $token = $user->createToken('integration', ['panel', 'courses'])->plainTextToken;

        $this->withToken($token)->getJson(route('panel.v1.recommended-songs.index'))->assertForbidden();
    }

    public function test_token_with_the_content_ability_is_accepted(): void
    {
        $user = $this->createUserWithRole('teacher');

        $this->withToken($user->createToken('integration', ['panel', 'content'])->plainTextToken)
            ->getJson(route('panel.v1.recommended-songs.index'))
            ->assertOk();
    }

    public function test_student_token_is_forbidden(): void
    {
        $student = Student::factory()->create();

        $this->withToken($student->createToken('student', ['app'])->plainTextToken)
            ->getJson(route('panel.v1.recommended-songs.index'))
            ->assertForbidden();
    }

    public function test_rows_come_by_title_with_their_levels_and_file(): void
    {
        $danceType = DanceType::factory()->create();
        $second = Level::factory()->create(['dance_type_id' => $danceType->id, 'name' => 'Básico 2', 'sort_order' => 2]);
        $first = Level::factory()->create(['dance_type_id' => $danceType->id, 'name' => 'Básico 1', 'sort_order' => 1]);
        $tula = RecommendedSong::factory()->create([
            'title' => 'El Cuarto de Tula',
            'artist' => 'Buena Vista Social Club',
            'audio_file_path' => 'musica-salsa-casino/tula.mp3',
            'audio_file_duration_seconds' => 431,
        ]);
        $tula->levels()->attach([$second->id, $first->id]);
        $bamboleo = RecommendedSong::factory()->withoutAudioFile()->inactive()->create(['title' => 'Bamboleo']);
        RecommendedSong::factory()->create(['title' => 'Borrada'])->delete();

        $this->actingAs($this->createUserWithRole('teacher'));

        $this->getJson(route('panel.v1.recommended-songs.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', $bamboleo->id)
            ->assertJsonPath('data.0.is_active', false)
            ->assertJsonPath('data.0.audio_file_path', null)
            ->assertJsonPath('data.0.audio.available', false)
            ->assertJsonPath('data.0.levels', [])
            ->assertJsonPath('data.1.id', $tula->id)
            ->assertJsonPath('data.1.title', 'El Cuarto de Tula')
            ->assertJsonPath('data.1.artist', 'Buena Vista Social Club')
            ->assertJsonPath('data.1.audio_file_path', 'musica-salsa-casino/tula.mp3')
            ->assertJsonPath('data.1.audio.available', true)
            ->assertJsonPath('data.1.audio.format', 'mp3')
            ->assertJsonPath('data.1.audio.duration_seconds', 431)
            ->assertJsonPath('data.1.is_active', true)
            ->assertJsonPath('data.1.levels', [
                ['id' => $first->id, 'name' => 'Básico 1'],
                ['id' => $second->id, 'name' => 'Básico 2'],
            ]);
    }

    public function test_rows_are_paginated(): void
    {
        RecommendedSong::factory()->count(25)->create();

        $this->actingAs($this->createUserWithRole('admin'));

        $this->getJson(route('panel.v1.recommended-songs.index'))
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.last_page', 2);

        $this->getJson(route('panel.v1.recommended-songs.index', ['page' => 2]))
            ->assertOk()
            ->assertJsonCount(5, 'data');
    }

    public function test_rows_can_be_filtered_by_level_status_and_search(): void
    {
        [$basic, $intermediate] = Level::factory()->count(2)->create();
        $tula = RecommendedSong::factory()->create(['title' => 'El Cuarto de Tula', 'artist' => 'Buena Vista Social Club']);
        $tula->levels()->attach($basic);
        $bamboleo = RecommendedSong::factory()->create(['title' => 'Bamboleo', 'artist' => 'Gipsy Kings']);
        $bamboleo->levels()->attach([$basic->id, $intermediate->id]);
        $rumba = RecommendedSong::factory()->inactive()->create(['title' => 'La Rumba me llamó yo', 'artist' => 'Daymé Arocena']);
        $rumba->levels()->attach($intermediate);

        $this->actingAs($this->createUserWithRole('admin'));

        $this->assertRowIds(['level_id' => $basic->id], [$tula->id, $bamboleo->id]);
        $this->assertRowIds(['level_id' => $intermediate->id], [$bamboleo->id, $rumba->id]);
        $this->assertRowIds(['is_active' => 0], [$rumba->id]);
        $this->assertRowIds(['is_active' => 1, 'level_id' => $intermediate->id], [$bamboleo->id]);
        $this->assertRowIds(['search' => 'tula'], [$tula->id]);
        $this->assertRowIds(['search' => 'gipsy'], [$bamboleo->id]);
        $this->assertRowIds(['search' => '100%'], []);
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $deleted = Level::factory()->create();
        $deleted->delete();

        $this->actingAs($this->createUserWithRole('admin'));

        $this->getJson(route('panel.v1.recommended-songs.index', [
            'level_id' => $deleted->id,
            'is_active' => 'maybe',
            'per_page' => 500,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['level_id', 'is_active', 'per_page']);
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  list<int>  $expectedIds
     */
    private function assertRowIds(array $query, array $expectedIds): void
    {
        $ids = $this->getJson(route('panel.v1.recommended-songs.index', $query))
            ->assertOk()
            ->json('data.*.id');

        $this->assertEqualsCanonicalizing($expectedIds, $ids, 'Filtros: '.json_encode($query));
    }
}
