<?php

namespace Tests\Feature;

use App\Models\DanceType;
use App\Models\Level;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ContentPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guests_cannot_view_content_index(): void
    {
        $this->get(route('content.index'))->assertRedirect();
    }

    public function test_levels_from_different_dance_types_can_share_sort_order(): void
    {
        $salsa = DanceType::factory()->create();
        $bachata = DanceType::factory()->create();

        Level::factory()->for($salsa)->create(['sort_order' => 1]);
        Level::factory()->for($bachata)->create(['sort_order' => 1]);

        $this->assertSame(2, Level::query()->where('sort_order', 1)->count());
    }

    public function test_content_index_is_a_shell_without_the_catalog(): void
    {
        $this->actingAsAdmin();
        DanceType::factory()->create();

        $this->get(route('content.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('content/index')
                ->where('canDelete', true)
                ->missing('danceTypes'));
    }

    public function test_dance_type_page_only_shares_its_id(): void
    {
        $this->actingAsAdmin();
        $danceType = DanceType::factory()->create();

        $this->get(route('content.show', ['danceType' => $danceType->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('content/show')
                ->where('danceTypeId', $danceType->id)
                ->where('canDelete', true)
                ->missing('danceType'));
    }

    public function test_level_page_shares_route_ids_and_video_upload_settings(): void
    {
        config(['cubania.figure_videos.max_upload_bytes' => 1024]);
        $this->actingAsAdmin();
        $danceType = DanceType::factory()->create();
        $level = Level::factory()->for($danceType)->create();

        $this->get(route('content.levels.show', [
            'danceType' => $danceType->id,
            'level' => $level->id,
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('content/level')
                ->where('danceTypeId', $danceType->id)
                ->where('levelId', $level->id)
                ->where('canDelete', true)
                ->has('figureVideo.enabled')
                ->where('figureVideo.maxSizeBytes', 1024)
                ->missing('level')
                ->missing('danceType'));
    }

    public function test_content_help_mode_is_disabled_by_default(): void
    {
        config(['cubania.content_help.enabled' => false]);
        $this->actingAsAdmin();
        $danceType = DanceType::factory()->create();
        $level = Level::factory()->for($danceType)->create();

        $this->get(route('content.index'))
            ->assertInertia(fn (Assert $page) => $page->where('contentHelpMode', false));

        $this->get(route('content.show', ['danceType' => $danceType->id]))
            ->assertInertia(fn (Assert $page) => $page->where('contentHelpMode', false));

        $this->get(route('content.levels.show', ['danceType' => $danceType->id, 'level' => $level->id]))
            ->assertInertia(fn (Assert $page) => $page->where('contentHelpMode', false));
    }

    public function test_content_help_mode_is_shared_with_content_pages_when_enabled(): void
    {
        config(['cubania.content_help.enabled' => true]);
        $this->actingAsAdmin();
        $danceType = DanceType::factory()->create();
        $level = Level::factory()->for($danceType)->create();

        $this->get(route('content.index'))
            ->assertInertia(fn (Assert $page) => $page->where('contentHelpMode', true));

        $this->get(route('content.show', ['danceType' => $danceType->id]))
            ->assertInertia(fn (Assert $page) => $page->where('contentHelpMode', true));

        $this->get(route('content.levels.show', ['danceType' => $danceType->id, 'level' => $level->id]))
            ->assertInertia(fn (Assert $page) => $page->where('contentHelpMode', true));
    }

    public function test_level_from_another_dance_type_is_not_found(): void
    {
        $this->actingAsAdmin();
        $salsa = DanceType::factory()->create();
        $bachata = DanceType::factory()->create();
        $level = Level::factory()->for($bachata)->create();

        $this->get(route('content.levels.show', [
            'danceType' => $salsa->id,
            'level' => $level->id,
        ]))->assertNotFound();
    }

    public function test_legacy_levels_index_redirects_to_content(): void
    {
        $this->actingAsAdmin();

        $this->get(route('levels'))
            ->assertRedirect(route('content.index'));
    }

    public function test_legacy_level_show_redirects_to_nested_content_level(): void
    {
        $this->actingAsAdmin();
        $danceType = DanceType::factory()->create();
        $level = Level::factory()->for($danceType)->create();

        $this->get(route('levels.show', ['level' => $level->id]))
            ->assertRedirect(route('content.levels.show', [
                'danceType' => $danceType->id,
                'level' => $level->id,
            ]));
    }

    public function test_staff_cannot_view_content_index(): void
    {
        $user = $this->createUserWithRole('staff');

        $this->actingAs($user);

        $this->get(route('content.index'))->assertForbidden();
    }

    public function test_teacher_can_view_content_index(): void
    {
        $user = $this->createUserWithRole('teacher');

        $this->actingAs($user);

        $this->get(route('content.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('content/index')
                ->where('canDelete', false));
    }

    private function actingAsAdmin(): User
    {
        $adminRole = Role::factory()->create([
            'name' => 'Admin',
            'slug' => 'admin',
        ]);
        $user = User::factory()->create([
            'role_id' => $adminRole->id,
        ]);

        $this->actingAs($user);

        return $user;
    }
}
