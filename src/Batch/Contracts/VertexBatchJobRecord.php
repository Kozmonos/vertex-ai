<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Batch\Contracts;

interface VertexBatchJobRecord
{
    public function isTerminal(): bool;

    public function externalJobId(): string;
}
