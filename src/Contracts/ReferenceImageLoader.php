<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Contracts;

interface ReferenceImageLoader
{
    /**
     * @return array{mime_type: string, bytes: string}
     */
    public function read(string $url): array;
}
