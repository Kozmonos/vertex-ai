<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Support;

final class PackageConfig
{
    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        /** @var array<string, mixed> $config */
        $config = require dirname(__DIR__, 2).'/config/vertex-ai.php';

        return $config;
    }
}
