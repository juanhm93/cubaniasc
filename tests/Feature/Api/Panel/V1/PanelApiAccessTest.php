<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Panel\V1;

use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PanelApiAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_member_with_web_session_reads_profile_without_token(): void
    {
        $user = $this->createUserWithRole('staff', ['name' => 'Laura Staff']);

        $this->actingAs($user)
            ->getJson(route('panel.v1.me'))
            ->assertOk()
            ->assertJsonPath('data.name', 'Laura Staff')
            ->assertJsonPath('data.role.slug', 'staff')
            ->assertJsonPath('data.abilities.courses', true)
            ->assertJsonPath('data.abilities.payments', false);
    }

    public function test_guest_is_unauthorized(): void
    {
        $this->get(route('panel.v1.me'))->assertUnauthorized();
    }

    public function test_pending_user_is_forbidden_with_json(): void
    {
        $user = $this->createUserWithRole('staff', ['status' => 'pending']);

        $this->actingAs($user)
            ->getJson(route('panel.v1.me'))
            ->assertForbidden()
            ->assertJsonStructure(['message']);
    }

    public function test_team_member_token_with_panel_ability_is_accepted(): void
    {
        $user = $this->createUserWithRole('staff');
        $token = $user->createToken('integration', ['panel'])->plainTextToken;

        $this->withToken($token)
            ->getJson(route('panel.v1.me'))
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_token_without_explicit_panel_ability_is_forbidden(): void
    {
        $user = $this->createUserWithRole('admin');
        $token = $user->createToken('integration')->plainTextToken;

        $this->withToken($token)
            ->getJson(route('panel.v1.me'))
            ->assertForbidden();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function studentTokenAbilities(): array
    {
        return [
            'app token' => ['app'],
            'review token' => ['review'],
            'token with panel ability' => ['panel'],
        ];
    }

    #[DataProvider('studentTokenAbilities')]
    public function test_student_tokens_are_forbidden(string $ability): void
    {
        $token = Student::factory()->create()->createToken('student', [$ability])->plainTextToken;

        $this->withToken($token)
            ->getJson(route('panel.v1.me'))
            ->assertForbidden();
    }

    public function test_team_member_token_cannot_use_the_student_app_api(): void
    {
        $token = $this->createUserWithRole('admin')->createToken('integration', ['panel', 'app'])->plainTextToken;

        $this->withToken($token)
            ->getJson(route('v1.me'))
            ->assertForbidden();
    }
}
