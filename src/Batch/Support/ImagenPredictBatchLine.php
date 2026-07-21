<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Batch\Support;

use Kozmonos\VertexAi\Batch\Data\BatchRequestLine;

final class ImagenPredictBatchLine
{
    public static function build(string $key, string $prompt, string $aspectRatio): BatchRequestLine
    {
        return new BatchRequestLine(
            key: $key,
            request: [
                'instances' => [['prompt' => $prompt]],
                'parameters' => [
                    'aspectRatio' => $aspectRatio,
                    'sampleCount' => 1,
                ],
            ],
        );
    }
}
