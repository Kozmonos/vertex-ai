<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Infrastructure\Auth;

use Kozmonos\VertexAi\Contracts\AccessTokenProvider;

final class StaticAccessTokenProvider implements AccessTokenProvider
{
    public function __construct(
        private readonly string $token,
    ) {}

    public function fetch(): string
    {
        return $this->token;
    }
}
