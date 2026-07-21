<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Contracts;

interface TtsVoiceCatalog
{
    /**
     * @return array<string, mixed>
     */
    public function resolve(string $voiceId): array;
}
