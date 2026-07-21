<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Enums;

enum AiCapability: string
{
    case Text = 'text';
    case Image = 'image';
    case Video = 'video';
    case Tts = 'tts';
    case Stt = 'stt';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Text',
            self::Image => 'Image',
            self::Video => 'Video',
            self::Tts => 'TTS',
            self::Stt => 'STT',
        };
    }
}
