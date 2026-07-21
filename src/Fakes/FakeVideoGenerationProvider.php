<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Fakes;

use Kozmonos\VertexAi\Contracts\VideoGenerationProvider;
use Kozmonos\VertexAi\Data\VideoGenerationResult;

final class FakeVideoGenerationProvider implements VideoGenerationProvider
{
    /** @var array<string, mixed>|null */
    public ?array $lastCall = null;

    public function __construct(
        private ?VideoGenerationResult $result = null,
    ) {}

    public function setResult(VideoGenerationResult $result): void
    {
        $this->result = $result;
    }

    public function generateVideo(
        string $prompt,
        string $modelId,
        int $durationSeconds,
        array $options = [],
    ): VideoGenerationResult {
        $this->lastCall = compact('prompt', 'modelId', 'durationSeconds', 'options');

        return $this->result ?? new VideoGenerationResult(
            videoUrl: 'https://fake.test/video.mp4',
            rawResponse: ['fake' => true],
            durationSeconds: $durationSeconds,
        );
    }
}
