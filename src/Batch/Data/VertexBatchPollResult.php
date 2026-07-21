<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Batch\Data;

use Kozmonos\VertexAi\Batch\Support\VertexBatchJobState;

final readonly class VertexBatchPollResult
{
    public function __construct(
        public ?string $state,
        public ?string $errorMessage,
        public bool $skipped = false,
        public bool $wasAlreadySucceeded = false,
    ) {}

    public static function skipped(): self
    {
        return new self(state: null, errorMessage: null, skipped: true);
    }

    public static function alreadySucceeded(?string $state = VertexBatchJobState::SUCCEEDED): self
    {
        return new self(
            state: $state,
            errorMessage: null,
            wasAlreadySucceeded: true,
        );
    }

    public static function fromPoll(?string $state, ?string $errorMessage): self
    {
        return new self(state: $state, errorMessage: $errorMessage);
    }

    public function isSucceeded(): bool
    {
        return VertexBatchJobState::isSucceeded($this->state) || $this->wasAlreadySucceeded;
    }

    public function isCancelled(): bool
    {
        return VertexBatchJobState::isCancelled($this->state);
    }

    public function isFailedOrPaused(): bool
    {
        return VertexBatchJobState::isFailedOrPaused($this->state);
    }

    public function isTerminal(): bool
    {
        return VertexBatchJobState::isTerminal($this->state);
    }
}
