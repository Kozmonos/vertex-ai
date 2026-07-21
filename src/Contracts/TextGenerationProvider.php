<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Contracts;

use Kozmonos\VertexAi\Data\TextGenerationConfig;
use Kozmonos\VertexAi\Data\TextGenerationResult;

interface TextGenerationProvider
{
    /**
     * @param  array<string, mixed>  $responseSchema
     */
    public function generateText(
        string $systemPrompt,
        string $userPrompt,
        string $modelId,
        array $responseSchema = [],
        ?string $imageBase64 = null,
        ?TextGenerationConfig $config = null,
    ): TextGenerationResult;
}
