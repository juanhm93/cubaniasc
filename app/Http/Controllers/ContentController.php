<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\DanceType;
use App\Models\Level;
use App\Services\Content\FigureVideoStorage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Shells of the content screens. The catalog itself (dance types, levels and figures)
 * is read from the panel API (`/api/panel/v1/dance-types`).
 */
class ContentController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('content/index', [
            'canDelete' => $this->canDelete($request),
            'contentHelpMode' => $this->contentHelpMode(),
        ]);
    }

    public function show(Request $request, DanceType $danceType): Response
    {
        return Inertia::render('content/show', [
            'danceTypeId' => $danceType->id,
            'canDelete' => $this->canDelete($request),
            'contentHelpMode' => $this->contentHelpMode(),
        ]);
    }

    public function level(Request $request, DanceType $danceType, Level $level, FigureVideoStorage $figureVideos): Response
    {
        return Inertia::render('content/level', [
            'danceTypeId' => $danceType->id,
            'levelId' => $level->id,
            'canDelete' => $this->canDelete($request),
            'contentHelpMode' => $this->contentHelpMode(),
            'figureVideo' => [
                'enabled' => $figureVideos->isConfigured(),
                'maxSizeBytes' => $figureVideos->maxUploadBytes(),
            ],
        ]);
    }

    private function contentHelpMode(): bool
    {
        return (bool) config('cubania.content_help.enabled');
    }

    private function canDelete(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && ($user->isAdmin() || $user->isOwner());
    }
}
