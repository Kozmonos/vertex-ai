<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Contracts;

interface AccessTokenProvider
{
    public function fetch(): string;
}
