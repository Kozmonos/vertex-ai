<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Fakes;

use Kozmonos\VertexAi\Contracts\TextGenerationProvider;
use Kozmonos\VertexAi\Data\TextGenerationConfig;
use Kozmonos\VertexAi\Data\TextGenerationResult;

final class FakeTextGenerationProvider implements TextGenerationProvider
{
    /** @var array<string, mixed>|null */
    public ?array $lastCall = null;

    /** @var list<TextGenerationResult> */
    private array $resultQueue = [];

    public function __construct(
        private ?TextGenerationResult $result = null,
    ) {}

    public function setResult(TextGenerationResult $result): void
    {
        $this->result = $result;
        $this->resultQueue = [];
    }

    public function pushResult(TextGenerationResult $result): void
    {
        $this->resultQueue[] = $result;
    }

    /**
     * @param  array<string, mixed>  $responseSchema
     */
    public function generateText(
        string $systemPrompt,
        string $userPrompt,
        string $modelId,
        array $responseSchema = [],
        ?string $imageBase64 = null,
        ?TextGenerationConfig $config = null,
    ): TextGenerationResult {
        $this->lastCall = compact('systemPrompt', 'userPrompt', 'modelId', 'responseSchema', 'imageBase64', 'config');

        if ($this->resultQueue !== []) {
            return array_shift($this->resultQueue);
        }

        $synthesized = $this->synthesizeResponse($responseSchema);

        if ($synthesized !== null) {
            return new TextGenerationResult(
                text: $synthesized,
                rawResponse: ['fake' => true, 'synthesized' => true],
            );
        }

        if ($this->result !== null) {
            return $this->result;
        }

        return new TextGenerationResult(
            text: '{"items":[]}',
            rawResponse: ['fake' => true],
        );
    }

    /**
     * @param  array<string, mixed>  $responseSchema
     */
    private function synthesizeResponse(array $responseSchema): ?string
    {
        $properties = $responseSchema['properties'] ?? null;

        if (! is_array($properties)) {
            return null;
        }

        foreach (array_keys($properties) as $propertyName) {
            if (! is_string($propertyName)) {
                continue;
            }

            return json_encode([
                $propertyName => $this->syntheticItemsForProperty($propertyName),
            ], JSON_THROW_ON_ERROR);
        }

        return null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function syntheticItemsForProperty(string $propertyName): array
    {
        return [
            [
                'index' => 0,
                'label' => "Synthetic {$propertyName} item",
            ],
        ];
    }
}
