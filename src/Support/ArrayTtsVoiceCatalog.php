<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Support;

use RuntimeException;

final class ArrayTtsVoiceCatalog implements \Kozmonos\VertexAi\Contracts\TtsVoiceCatalog
{
    /**
     * @param  array<int, array<string, mixed>>  $voices
     */
    public function __construct(
        private readonly array $voices,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function resolve(string $voiceId): array
    {
        foreach ($this->voices as $voice) {
            if (($voice['id'] ?? null) === $voiceId) {
                return $voice;
            }
        }

        throw new RuntimeException("Unknown TTS voice catalog key [{$voiceId}].");
    }
}
