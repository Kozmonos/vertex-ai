<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Enums;

enum AiProvider: string
{
    case Vertex = 'vertex';
    case Google = 'google';
    case Deepgram = 'deepgram';

    public function label(): string
    {
        return match ($this) {
            self::Vertex => 'Vertex AI',
            self::Google => 'Google Cloud',
            self::Deepgram => 'Deepgram',
        };
    }
}
