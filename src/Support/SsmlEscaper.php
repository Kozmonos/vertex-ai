<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Support;

final class SsmlEscaper
{
    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    public static function speak(string ...$parts): string
    {
        $escaped = array_map(self::escape(...), array_filter($parts, static fn (string $part): bool => $part !== ''));

        return '<speak>'.implode(' ', $escaped).'</speak>';
    }
}
