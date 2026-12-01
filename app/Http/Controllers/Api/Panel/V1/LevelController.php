<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Panel\V1;

use App\Actions\ReorderSortOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReorderLevelsRequest;
use App\Http\Requests\StoreLevelRequest;
use App\Http\Requests\UpdateLevelRequest;
use App\Http\Resources\Panel\V1\LevelResource;
use App\Models\DanceType;
use App\Models\Level;
use App\Support\UniqueSlug;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Levels of a dance type in the content catalog.
 */
final class LevelController extends Controller
{
    /**
     * The level with its dance type and figures. The route scopes the level to the dance type.
     */
    public function show(Request $request, DanceType $danceType, Level $level): LevelResource
    {
        $request->user()?->can('view', $level) || abort(403);

        $level->setRelation('danceType', $danceType);
        $level->load([
            'levelContents' => function ($query): void {
                $query->orderBy('sort_order');
            },
        ]);

        return new LevelResource($level);
    }

    public function store(StoreLevelRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $danceTypeId = (int) $validated['dance_type_id'];

        $level = Level::query()->create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'slug' => UniqueSlug::for(Level::class, $validated['name'], 'level'),
            'sort_order' => ((int) Level::withTrashed()->where('dance_type_id', $danceTypeId)->max('sort_order')) + 1,
            'dance_type_id' => $danceTypeId,
        ]);

        $level->load('danceType')->setRelation('levelContents', $level->newCollection());

        return (new LevelResource($level))->response()->setStatusCode(201);
    }

    public function update(UpdateLevelRequest $request, Level $level): LevelResource
    {
        $level->update($request->validated());

        return new LevelResource($level->load('danceType'));
    }

    public function reorder(ReorderLevelsRequest $request, DanceType $danceType, ReorderSortOrder $reorder): Response
    {
        $reorder->execute(
            Level::query()->where('dance_type_id', $danceType->id),
            $request->orderedIds(),
        );

        return response()->noContent();
    }

    public function destroy(Request $request, Level $level): JsonResponse|Response
    {
        $request->user()?->can('delete', $level) || abort(403);

        if ($level->isUsedByCourses()) {
            return response()->json([
                'message' => 'No se puede eliminar un nivel asociado a un curso.',
            ], 422);
        }

        $level->levelContents()->delete();
        $level->delete();

        return response()->noContent();
    }
}
