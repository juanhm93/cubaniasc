<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Songs\SaveRecommendedSong;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRecommendedSongRequest;
use App\Http\Requests\UpdateRecommendedSongRequest;
use App\Models\RecommendedSong;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RecommendedSongController extends Controller
{
    /**
     * Shell of the review music list; songs load from `GET /api/panel/v1/recommended-songs`
     * and the level catalog of the form and the filter from `options/levels`.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('admin/recommended-songs/index', [
            'filters' => [
                'search' => $request->query('search'),
                'level_id' => $request->query('level_id'),
                'is_active' => $request->query('is_active'),
            ],
        ]);
    }

    public function store(StoreRecommendedSongRequest $request, SaveRecommendedSong $save): RedirectResponse
    {
        $save->execute(new RecommendedSong, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Canción creada.',
        ]);

        return redirect()->route('admin.recommended-songs.index');
    }

    public function update(UpdateRecommendedSongRequest $request, RecommendedSong $recommendedSong, SaveRecommendedSong $save): RedirectResponse
    {
        $save->execute($recommendedSong, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Canción actualizada.',
        ]);

        return redirect()->route('admin.recommended-songs.index');
    }

    /**
     * Soft-delete a song. Past review sessions keep their reference to it.
     */
    public function destroy(RecommendedSong $recommendedSong): RedirectResponse
    {
        $recommendedSong->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Canción eliminada.',
        ]);

        return redirect()->route('admin.recommended-songs.index');
    }
}
