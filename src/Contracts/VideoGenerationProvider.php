<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Contracts;

use Kozmonos\VertexAi\Data\VideoGenerationResult;

interface VideoGenerationProvider
{
    /**
     * @param  array<string, mixed>  $options
     */
    public function generateVideo(
        string $prompt,
        string $modelId,
        int $durationSeconds,
        array $options = [],
    ): VideoGenerationResult;
}
