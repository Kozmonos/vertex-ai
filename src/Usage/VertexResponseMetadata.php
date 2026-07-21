<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Usage;

final class VertexResponseMetadata
{
    /**
     * @param  array<string, mixed>  $rawResponse
     * @return array{finishReason: ?string, candidatesTokenCount: ?int, thoughtsTokenCount: ?int}
     */
    public static function fromResponse(array $rawResponse): array
    {
        $candidates = $rawResponse['candidates'] ?? null;

        if (! is_array($candidates) || ! isset($candidates[0]) || ! is_array($candidates[0])) {
            return [
                'finishReason' => null,
                'candidatesTokenCount' => null,
                'thoughtsTokenCount' => null,
            ];
        }

        $first = $candidates[0];
        $usage = $rawResponse['usageMetadata'] ?? null;
        $usage = is_array($usage) ? $usage : [];

        return [
            'finishReason' => is_string($first['finishReason'] ?? null) ? $first['finishReason'] : null,
            'candidatesTokenCount' => is_numeric($usage['candidatesTokenCount'] ?? null) ? (int) $usage['candidatesTokenCount'] : null,
            'thoughtsTokenCount' => is_numeric($usage['thoughtsTokenCount'] ?? null) ? (int) $usage['thoughtsTokenCount'] : null,
        ];
    }
}
