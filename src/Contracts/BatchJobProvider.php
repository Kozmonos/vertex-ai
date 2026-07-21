<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Contracts;

interface BatchJobProvider
{
    public function cancel(string $externalJobId): void;

    /**
     * @return array<string, mixed>
     */
    public function getStatus(string $externalJobId): array;
}
