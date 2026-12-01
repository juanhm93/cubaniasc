<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Panel\V1;

use App\Actions\ReorderSortOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReorderLevelContentsRequest;
use App\Http\Requests\StoreLevelContentRequest;
use App\Http\Requests\UpdateLevelContentRequest;
use App\Http\Resources\Panel\V1\LevelContentResource;
use App\Models\Level;
use App\Models\LevelContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Figures of a level. Their own MP4 is managed by {@see LevelContentVideoController}.
 */
final class LevelContentController extends Controller
{
    public function store(StoreLevelContentRequest $request, Level $level): JsonResponse
    {
        $validated = $request->validated();

        $content = $level->levelContents()->create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'video_url' => $validated['video_url'] ?? null,
            'sort_order' => ((int) $level->levelContents()->withTrashed()->max('sort_order')) + 1,
        ]);

        return (new LevelContentResource($content->refresh()))->response()->setStatusCode(201);
    }

    public function update(UpdateLevelContentRequest $request, LevelContent $levelContent): LevelContentResource
    {
        $levelContent->update($request->validated());

        return new LevelContentResource($levelContent->refresh());
    }

    public function reorder(ReorderLevelContentsRequest $request, Level $level, ReorderSortOrder $reorder): Response
    {
        $reorder->execute(
            LevelContent::query()->where('level_id', $level->id),
            $request->orderedIds(),
            65535,
        );

        return response()->noContent();
    }

    public function destroy(Request $request, LevelContent $levelContent): Response
    {
        $request->user()?->can('delete', $levelContent->level) || abort(403);

        $levelContent->delete();

        return response()->noContent();
    }
}
