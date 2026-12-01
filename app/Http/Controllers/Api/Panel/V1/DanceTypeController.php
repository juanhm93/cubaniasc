<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Panel\V1;

use App\Actions\ReorderSortOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReorderDanceTypesRequest;
use App\Http\Requests\StoreDanceTypeRequest;
use App\Http\Requests\UpdateDanceTypeRequest;
use App\Http\Resources\Panel\V1\DanceTypeResource;
use App\Models\DanceType;
use App\Support\UniqueSlug;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Dance types of the content catalog (`/contenido`).
 */
final class DanceTypeController extends Controller
{
    /**
     * Every dance type in the catalog's order, with its content counts.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->user()?->can('viewAny', DanceType::class) || abort(403);

        $danceTypes = DanceType::query()
            ->withCount(DanceType::contentCounts())
            ->orderBy('sort_order')
            ->get();

        return DanceTypeResource::collection($danceTypes);
    }

    public function store(StoreDanceTypeRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $danceType = DanceType::query()->create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'slug' => UniqueSlug::for(DanceType::class, $validated['name'], 'estilo'),
            'sort_order' => ((int) DanceType::withTrashed()->max('sort_order')) + 1,
        ]);

        $danceType->loadCount(DanceType::contentCounts());

        return (new DanceTypeResource($danceType))->response()->setStatusCode(201);
    }

    /**
     * The dance type with its levels and their figures, in the catalog's order.
     */
    public function show(Request $request, DanceType $danceType): DanceTypeResource
    {
        $request->user()?->can('view', $danceType) || abort(403);

        $danceType->load([
            'levels' => function ($query): void {
                $query->orderBy('sort_order')->with([
                    'levelContents' => function ($query): void {
                        $query->orderBy('sort_order');
                    },
                ]);
            },
        ]);
        $danceType->loadCount(DanceType::contentCounts());

        return new DanceTypeResource($danceType);
    }

    public function update(UpdateDanceTypeRequest $request, DanceType $danceType): DanceTypeResource
    {
        $danceType->update($request->validated());

        return new DanceTypeResource($danceType->loadCount(DanceType::contentCounts()));
    }

    public function reorder(ReorderDanceTypesRequest $request, ReorderSortOrder $reorder): Response
    {
        $reorder->execute(DanceType::query(), $request->orderedIds());

        return response()->noContent();
    }

    public function destroy(Request $request, DanceType $danceType): JsonResponse|Response
    {
        $request->user()?->can('delete', $danceType) || abort(403);

        if ($danceType->isUsedByCourses()) {
            return response()->json([
                'message' => 'No se puede eliminar un estilo asociado a un curso.',
            ], 422);
        }

        $danceType->load('levels');

        foreach ($danceType->levels as $level) {
            $level->levelContents()->delete();
            $level->delete();
        }

        $danceType->delete();

        return response()->noContent();
    }
}
