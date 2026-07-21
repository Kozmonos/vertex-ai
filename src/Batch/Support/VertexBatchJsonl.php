<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Batch\Support;

use Kozmonos\VertexAi\Batch\Data\BatchRequestLine;

final class VertexBatchJsonl
{
    /**
     * @param  list<BatchRequestLine|array{key: string, request: array<string, mixed>}>  $lines
     */
    public static function encode(array $lines): string
    {
        $encoded = array_map(function (BatchRequestLine|array $line): string {
            $payload = $line instanceof BatchRequestLine ? $line->toArray() : $line;

            return (string) json_encode($payload, JSON_THROW_ON_ERROR);
        }, $lines);

        return implode("\n", $encoded)."\n";
    }
}
