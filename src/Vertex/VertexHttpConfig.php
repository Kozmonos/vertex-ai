<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Vertex;

use Kozmonos\VertexAi\Exceptions\AiProviderException;

use Kozmonos\VertexAi\Support\ConfigValue;

final readonly class VertexHttpConfig
{
    public function __construct(
        public int $timeout = 900,
        public int $maxAttempts = 3,
        public int $retrySleepMs = 1000,
    ) {}

    /**
     * @param  array<string, mixed>  $config
     */
    public static function fromArray(array $config): self
    {
        return new self(
            timeout: max(1, ConfigValue::int($config['timeout'] ?? null, 900)),
            maxAttempts: max(1, ConfigValue::int($config['max_attempts'] ?? null, 3)),
            retrySleepMs: max(0, ConfigValue::int($config['retry_sleep_ms'] ?? null, 1000)),
        );
    }
}
