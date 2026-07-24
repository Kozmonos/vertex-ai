<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Contracts;

use Kozmonos\VertexAi\Data\VideoGenerationResult;

interface VideoGenerationProvider
{
    /**
     * Generate a video clip (text-to-video or image-to-video).
     *
     * Supported `$options` keys:
     * - `source_image_url` (string): `gs://…` or HTTP/data URI loaded via ReferenceImageLoader
     * - `source_image_base64` (string): raw base64 image bytes (skips URL loading)
     * - `source_image_mime_type` (string): e.g. `image/png` (required for ambiguous `gs://` paths)
     * - `aspect_ratio` (string)
     * - `generate_audio` (bool)
     * - `storage_uri` (string): optional `gs://` output prefix
     *
     * @param  array<string, mixed>  $options
     */
    public function generateVideo(
        string $prompt,
        string $modelId,
        int $durationSeconds,
        array $options = [],
    ): VideoGenerationResult;
}
