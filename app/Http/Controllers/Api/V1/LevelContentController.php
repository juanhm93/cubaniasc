<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\FigureVideos\CreateFigureVideoUrl;
use App\Http\Controllers\Api\Review\Concerns\InteractsWithReviewSessions;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\LevelContentDownloadUrlRequest;
use App\Http\Resources\V1\Review\FigureResource;
use App\Models\Level;
use App\Models\LevelContent;
use App\Repositories\Review\ReviewFigureRepository;
use App\Services\Review\StudentLevelResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;

/**
 * The student's figures in the mobile app: those of their level and of the earlier ones
 * their course includes, the same pool the review offers from. It is how the app gets
 * the figures' MP4, to play it in the review or to save it on the phone. Without an
 * active enrollment the list is empty.
 */
final class LevelContentController extends Controller
{
    use InteractsWithReviewSessions;

    public function __construct(
        private readonly StudentLevelResolver $levelResolver,
        private readonly ReviewFigureRepository $figures,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $student = $this->authenticatedStudent($request);
        $currentLevel = $this->levelResolver->findLevel($student);
        $levels = $currentLevel === null ? collect() : $this->levelResolver->resolveReviewLevels($student);

        return FigureResource::collection($this->figures->inLevels($this->idsOf($levels)))
            ->additional([
                'meta' => [
                    'current_level_id' => $currentLevel?->id,
                    'levels' => $levels
                        ->map(fn (Level $level): array => [
                            'id' => $level->id,
                            'name' => $level->name,
                            'slug' => $level->slug,
                            'sort_order' => $level->sort_order,
                            'is_current' => $level->is($currentLevel),
                        ])
                        ->values()
                        ->all(),
                ],
            ]);
    }

    /**
     * Signed URL to save or play the figure's MP4. Access is checked first (403), then
     * that the figure has its own video (404).
     */
    public function downloadUrl(
        LevelContentDownloadUrlRequest $request,
        LevelContent $content,
        CreateFigureVideoUrl $createUrl,
    ): JsonResponse {
        $student = $this->authenticatedStudent($request);
        $levelIds = $this->levelResolver->findLevel($student) === null
            ? []
            : $this->idsOf($this->levelResolver->resolveReviewLevels($student));

        if (! in_array((int) $content->level_id, $levelIds, true)) {
            abort(403, 'No tienes acceso a esta figura.');
        }

        if (! $content->hasVideoFile()) {
            abort(404, 'Esta figura no tiene video.');
        }

        return response()->json(['data' => $createUrl->execute($content, $request->purpose())]);
    }

    /**
     * @param  Collection<int, Level>  $levels
     * @return list<int>
     */
    private function idsOf(Collection $levels): array
    {
        return $levels->pluck('id')->map(fn (mixed $id): int => (int) $id)->values()->all();
    }
}
