<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Fakes;

use Kozmonos\VertexAi\Contracts\ImageGenerationProvider;
use Kozmonos\VertexAi\Data\ImageGenerationResult;

final class FakeImageGenerationProvider implements ImageGenerationProvider
{
    /** @var array<string, mixed>|null */
    public ?array $lastCall = null;

    public function __construct(
        private ?ImageGenerationResult $result = null,
    ) {}

    public function setResult(ImageGenerationResult $result): void
    {
        $this->result = $result;
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function generateImage(
        string $prompt,
        string $modelId,
        string $aspectRatio,
        array $options = [],
    ): ImageGenerationResult {
        $this->lastCall = compact('prompt', 'modelId', 'aspectRatio', 'options');

        return $this->result ?? new ImageGenerationResult(
            imageUrl: 'https://fake.test/image.png',
            rawResponse: ['fake' => true],
        );
    }
}
