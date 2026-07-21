<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Exceptions;

final class VertexException extends AiProviderException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
