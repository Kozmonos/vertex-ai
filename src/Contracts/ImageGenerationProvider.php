<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Contracts;

use Kozmonos\VertexAi\Data\ImageGenerationResult;

interface ImageGenerationProvider
{
    /**
     * @param  array<string, mixed>  $options
     */
    public function generateImage(
        string $prompt,
        string $modelId,
        string $aspectRatio,
        array $options = [],
    ): ImageGenerationResult;
}
