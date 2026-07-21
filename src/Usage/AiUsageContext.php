<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Usage;

final class AiUsageContext
{
    /** @var list<AiUsageFrame> */
    private static array $stack = [];

    public static function push(AiUsageFrame $frame): void
    {
        self::$stack[] = $frame;
    }

    public static function pop(): void
    {
        array_pop(self::$stack);
    }

    public static function current(): ?AiUsageFrame
    {
        if (self::$stack === []) {
            return null;
        }

        return self::$stack[array_key_last(self::$stack)];
    }

    public static function set(AiUsageFrame $frame): void
    {
        if (self::$stack === []) {
            self::push($frame);

            return;
        }

        self::$stack[array_key_last(self::$stack)] = $frame;
    }

    /**
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public static function run(AiUsageFrame $frame, callable $callback): mixed
    {
        self::push($frame);

        try {
            return $callback();
        } finally {
            self::pop();
        }
    }

    public static function flush(): void
    {
        self::$stack = [];
    }
}
