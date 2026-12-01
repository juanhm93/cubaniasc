<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Panel\V1;

use App\Actions\Songs\ListRecommendedSongs;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\V1\IndexRecommendedSongsRequest;
use App\Http\Resources\Panel\V1\RecommendedSongResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class RecommendedSongController extends Controller
{
    /**
     * Songs recommended in the review, with their levels. The level catalog comes from `options/levels`.
     */
    public function index(IndexRecommendedSongsRequest $request, ListRecommendedSongs $songs): AnonymousResourceCollection
    {
        return RecommendedSongResource::collection(
            $songs->execute($request->filters(), $request->perPage()),
        );
    }
}
