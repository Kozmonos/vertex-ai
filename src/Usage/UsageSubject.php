<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Usage;

final readonly class UsageSubject
{
    public function __construct(
        public string $type,
        public string|int $id,
    ) {}
}
