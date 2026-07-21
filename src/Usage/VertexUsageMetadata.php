<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Usage;

final class VertexUsageMetadata
{
    /**
     * @param  array<string, mixed>  $rawResponse
     */
    public static function fromResponse(array $rawResponse): UsageMetrics
    {
        $usage = $rawResponse['usageMetadata'] ?? null;

        if (! is_array($usage)) {
            $nested = $rawResponse['response'] ?? null;
            if (is_array($nested) && is_array($nested['usageMetadata'] ?? null)) {
                $usage = $nested['usageMetadata'];
            }
        }

        if (! is_array($usage)) {
            return new UsageMetrics;
        }

        $input = self::intOrNull($usage['promptTokenCount'] ?? null);
        $candidates = self::intOrNull($usage['candidatesTokenCount'] ?? null);
        $thoughts = self::intOrNull($usage['thoughtsTokenCount'] ?? null);
        $output = null;

        if ($candidates !== null || $thoughts !== null) {
            $output = ($candidates ?? 0) + ($thoughts ?? 0);
        }

        return new UsageMetrics(
            inputTokens: $input,
            outputTokens: $output,
        );
    }

    private static function intOrNull(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }
}
