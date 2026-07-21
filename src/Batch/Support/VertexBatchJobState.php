<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Batch\Support;

final class VertexBatchJobState
{
    /** @var list<string> */
    public const TERMINAL = [
        self::SUCCEEDED,
        self::FAILED,
        self::CANCELLED,
        self::PAUSED,
    ];

    public const PENDING = 'JOB_STATE_PENDING';

    public const RUNNING = 'JOB_STATE_RUNNING';

    public const SUCCEEDED = 'JOB_STATE_SUCCEEDED';

    public const FAILED = 'JOB_STATE_FAILED';

    public const CANCELLED = 'JOB_STATE_CANCELLED';

    public const PAUSED = 'JOB_STATE_PAUSED';

    public static function isTerminal(?string $state): bool
    {
        return in_array($state, self::TERMINAL, true);
    }

    public static function isActive(?string $state): bool
    {
        return ! self::isTerminal($state);
    }

    public static function isSucceeded(?string $state): bool
    {
        return $state === self::SUCCEEDED;
    }

    public static function isCancelled(?string $state): bool
    {
        return $state === self::CANCELLED;
    }

    /**
     * @return list<string>
     */
    public static function failedOrPausedStates(): array
    {
        return [self::FAILED, self::PAUSED];
    }

    public static function isFailedOrPaused(?string $state): bool
    {
        return in_array($state, self::failedOrPausedStates(), true);
    }
}
