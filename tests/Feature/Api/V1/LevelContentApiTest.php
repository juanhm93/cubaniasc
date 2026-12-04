<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Api\V1\Auth\VerifyLoginCodeController;
use App\Models\Course;
use App\Models\DanceType;
use App\Models\Enrollment;
use App\Models\Level;
use App\Models\LevelContent;
use App\Models\Student;
use DateTimeInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LevelContentApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['filesystems.disks.r2.bucket' => 'cubania-videos-test']);
        Storage::fake('r2');
        Storage::disk('r2')->buildTemporaryUrlsUsing(
            fn (string $path, DateTimeInterface $expiration, array $options): string => 'https://r2.test/'.$path.'?'.http_build_query([
                'expires' => $expiration->getTimestamp(),
                'disposition' => $options['ResponseContentDisposition'] ?? null,
            ]),
        );
    }

    public function test_the_list_has_the_figures_of_the_students_level_and_the_earlier_ones(): void
    {
        [$student, $earlier, $current, $later] = $this->createStudentWithLevels();
        $earlierFigure = LevelContent::factory()->for($earlier)->create(['sort_order' => 1]);
        $secondCurrent = LevelContent::factory()->withVideoFile()->for($current)->create(['sort_order' => 2]);
        $firstCurrent = LevelContent::factory()->withoutVideo()->for($current)->create(['sort_order' => 1]);
        LevelContent::factory()->for($later)->create();

        $this->actingAsAppStudent($student)
            ->getJson(route('v1.level-contents.index'))
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', $firstCurrent->id)
            ->assertJsonPath('data.0.level_name', $current->name)
            ->assertJsonPath('data.0.video_url', null)
            ->assertJsonPath('data.0.video.available', false)
            ->assertJsonPath('data.0.video.version', 0)
            ->assertJsonPath('data.1.id', $secondCurrent->id)
            ->assertJsonPath('data.1.video.available', true)
            ->assertJsonPath('data.1.video.size_bytes', $secondCurrent->video_file_size_bytes)
            ->assertJsonPath('data.1.video.version', 1)
            ->assertJsonPath('data.2.id', $earlierFigure->id)
            ->assertJsonPath('meta.current_level_id', $current->id)
            ->assertJsonPath('meta.levels.0.id', $current->id)
            ->assertJsonPath('meta.levels.0.is_current', true)
            ->assertJsonPath('meta.levels.1.id', $earlier->id)
            ->assertJsonPath('meta.levels.1.is_current', false);
    }

    public function test_the_list_has_no_urls_or_object_keys(): void
    {
        [$student, , $current] = $this->createStudentWithLevels();
        $figure = LevelContent::factory()->withVideoFile()->for($current)->create()->fresh();

        $response = $this->actingAsAppStudent($student)->getJson(route('v1.level-contents.index'))->assertOk();

        $this->assertStringNotContainsString($figure->video_file_path, $response->getContent());
        $this->assertStringNotContainsString('r2.test', $response->getContent());
        $this->assertSame(['available', 'size_bytes', 'duration_seconds', 'version'], array_keys($response->json('data.0.video')));
    }

    public function test_without_an_active_enrollment_the_list_is_empty(): void
    {
        $this->actingAsAppStudent(Student::factory()->create())
            ->getJson(route('v1.level-contents.index'))
            ->assertOk()
            ->assertExactJson(['data' => [], 'meta' => ['current_level_id' => null, 'levels' => []]]);
    }

    public function test_a_student_gets_a_url_to_save_a_figure_video_by_default(): void
    {
        $this->freezeTime();
        [$student, $earlier] = $this->createStudentWithLevels();
        $figure = LevelContent::factory()->withVideoFile()->for($earlier)->create(['name' => 'Dile que no'])->fresh();
        $filename = 'dile-que-no-'.$figure->id.'-v1.mp4';

        $this->actingAsAppStudent($student)
            ->postJson(route('v1.level-contents.download-url', $figure))
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'url' => 'https://r2.test/'.$figure->video_file_path.'?'.http_build_query([
                        'expires' => now()->addMinutes(30)->getTimestamp(),
                        'disposition' => 'attachment; filename='.$filename,
                    ]),
                    'expires_at' => now()->addMinutes(30)->toIso8601String(),
                    'size_bytes' => $figure->video_file_size_bytes,
                    'version' => 1,
                    'filename' => $filename,
                ],
            ]);
    }

    public function test_a_student_gets_a_url_to_play_a_figure_video(): void
    {
        $this->freezeTime();
        [$student, , $current] = $this->createStudentWithLevels();
        $figure = LevelContent::factory()->withVideoFile()->for($current)->create();

        $response = $this->actingAsAppStudent($student)
            ->postJson(route('v1.level-contents.download-url', $figure), ['purpose' => 'stream'])
            ->assertOk()
            ->assertJsonPath('data.expires_at', now()->addMinutes(60)->toIso8601String());

        $this->assertStringContainsString('disposition=inline', $response->json('data.url'));
    }

    public function test_a_figure_outside_the_students_levels_is_forbidden(): void
    {
        [$student, , , $later] = $this->createStudentWithLevels();
        $figure = LevelContent::factory()->withVideoFile()->for($later)->create();

        $this->actingAsAppStudent($student)
            ->postJson(route('v1.level-contents.download-url', $figure))
            ->assertForbidden()
            ->assertJsonPath('message', 'No tienes acceso a esta figura.');
    }

    public function test_without_an_active_enrollment_every_figure_is_forbidden(): void
    {
        $figure = LevelContent::factory()->withVideoFile()->create();

        $this->actingAsAppStudent(Student::factory()->create())
            ->postJson(route('v1.level-contents.download-url', $figure))
            ->assertForbidden();
    }

    public function test_access_is_checked_before_availability(): void
    {
        [$student, , , $later] = $this->createStudentWithLevels();
        $figure = LevelContent::factory()->for($later)->create();

        $this->actingAsAppStudent($student)
            ->postJson(route('v1.level-contents.download-url', $figure))
            ->assertForbidden();
    }

    public function test_a_figure_without_its_own_video_is_not_found(): void
    {
        [$student, , $current] = $this->createStudentWithLevels();
        $youtubeOnly = LevelContent::factory()->for($current)->create();

        $this->actingAsAppStudent($student)
            ->postJson(route('v1.level-contents.download-url', $youtubeOnly))
            ->assertNotFound()
            ->assertJsonPath('message', 'Esta figura no tiene video.');
    }

    public function test_a_deleted_or_unknown_figure_is_not_found(): void
    {
        [$student, , $current] = $this->createStudentWithLevels();
        $figure = LevelContent::factory()->withVideoFile()->for($current)->create();
        $figure->delete();

        $client = $this->actingAsAppStudent($student);

        $client->postJson(route('v1.level-contents.download-url', $figure))->assertNotFound();
        $client->postJson(route('v1.level-contents.download-url', 999999))->assertNotFound();
    }

    public function test_an_unknown_purpose_is_rejected(): void
    {
        [$student, , $current] = $this->createStudentWithLevels();
        $figure = LevelContent::factory()->withVideoFile()->for($current)->create();

        $this->actingAsAppStudent($student)
            ->postJson(route('v1.level-contents.download-url', $figure), ['purpose' => 'share'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['purpose']);
    }

    public function test_storage_outages_answer_service_unavailable(): void
    {
        [$student, , $current] = $this->createStudentWithLevels();
        $figure = LevelContent::factory()->withVideoFile()->for($current)->create();
        config(['filesystems.disks.r2.bucket' => null]);

        $this->actingAsAppStudent($student)
            ->postJson(route('v1.level-contents.download-url', $figure))
            ->assertStatus(503)
            ->assertExactJson(['message' => 'El almacenamiento de videos no está disponible.']);
    }

    public function test_the_url_is_limited_per_minute(): void
    {
        [$student, , $current] = $this->createStudentWithLevels();
        $figure = LevelContent::factory()->withVideoFile()->for($current)->create();
        $client = $this->actingAsAppStudent($student);

        for ($request = 0; $request < 60; $request++) {
            $client->postJson(route('v1.level-contents.download-url', $figure))->assertOk();
        }

        $client->postJson(route('v1.level-contents.download-url', $figure))->assertTooManyRequests();
    }

    public function test_guests_and_tokens_without_the_app_ability_are_rejected(): void
    {
        [$student, , $current] = $this->createStudentWithLevels();
        $figure = LevelContent::factory()->withVideoFile()->for($current)->create();

        $this->getJson(route('v1.level-contents.index'))->assertUnauthorized();
        $this->postJson(route('v1.level-contents.download-url', $figure))->assertUnauthorized();

        $token = $student->createToken('review-panel', ['review'])->plainTextToken;

        $this->withToken($token)->getJson(route('v1.level-contents.index'))->assertForbidden();
        $this->withToken($token)->postJson(route('v1.level-contents.download-url', $figure))->assertForbidden();
    }

    public function test_the_examples_for_the_app_match_the_real_responses(): void
    {
        [$student, , $current] = $this->createStudentWithLevels();
        $figure = LevelContent::factory()->withVideoFile()->for($current)->create();
        $client = $this->actingAsAppStudent($student);

        $this->assertSame(
            $this->shapeOf($this->example('level-contents.json')),
            $this->shapeOf($client->getJson(route('v1.level-contents.index'))->json()),
        );
        $this->assertSame(
            $this->shapeOf($this->example('level-content-download-url.json')),
            $this->shapeOf($client->postJson(route('v1.level-contents.download-url', $figure))->json()),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function example(string $file): array
    {
        return json_decode((string) file_get_contents(base_path("docs/api/v1/examples/{$file}")), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * The keys of a response, with each list reduced to its first item.
     */
    private function shapeOf(mixed $value): mixed
    {
        if (! is_array($value)) {
            return null;
        }

        if (array_is_list($value)) {
            return $value === [] ? [] : [$this->shapeOf($value[0])];
        }

        ksort($value);

        return array_map(fn (mixed $item): mixed => $this->shapeOf($item), $value);
    }

    private function actingAsAppStudent(Student $student): static
    {
        $token = $student->createToken(VerifyLoginCodeController::TOKEN_PREFIX.'Pixel 8', ['app'])->plainTextToken;

        return $this->withToken($token);
    }

    /**
     * @return array{0: Student, 1: Level, 2: Level, 3: Level}
     */
    private function createStudentWithLevels(): array
    {
        $danceType = DanceType::factory()->create();
        [$earlier, $current, $later] = collect([1, 2, 3])
            ->map(fn (int $sortOrder): Level => Level::factory()->create([
                'dance_type_id' => $danceType->id,
                'sort_order' => $sortOrder,
            ]))
            ->all();

        $course = Course::factory()->create(['level_id' => $current->id, 'is_active' => true]);
        $student = Student::factory()->create();

        Enrollment::factory()->create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Active,
            'enrolled_at' => now()->subMonth(),
        ]);

        return [$student, $earlier, $current, $later];
    }
}
