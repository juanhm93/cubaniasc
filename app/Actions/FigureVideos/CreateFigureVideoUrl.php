<?php

declare(strict_types=1);

namespace App\Actions\FigureVideos;

use App\Enums\MediaUrlPurpose;
use App\Models\LevelContent;
use App\Services\Content\FigureVideoStorage;

/**
 * The signed URL a student gets to play or save a figure's MP4, with what a client needs
 * to track the download. The web review and the mobile app answer with this same shape.
 */
final class CreateFigureVideoUrl
{
    public function __construct(private readonly FigureVideoStorage $storage) {}

    /**
     * @param  int|null  $minutes  Defaults to the lifetime configured for the purpose.
     * @return array{url: string, expires_at: string, size_bytes: int|null, version: int, filename: string}
     */
    public function execute(LevelContent $content, MediaUrlPurpose $purpose, ?int $minutes = null): array
    {
        $minutes ??= (int) match ($purpose) {
            MediaUrlPurpose::Download => config('cubania.figure_videos.download_url_minutes'),
            MediaUrlPurpose::Stream => config('cubania.figure_videos.stream_url_minutes'),
        };

        $signed = $this->storage->signedUrl($content, $purpose, $minutes);

        return [
            'url' => $signed['url'],
            'expires_at' => $signed['expires_at']->toIso8601String(),
            'size_bytes' => $content->video_file_size_bytes,
            'version' => (int) $content->video_file_version,
            'filename' => $signed['filename'],
        ];
    }
}
