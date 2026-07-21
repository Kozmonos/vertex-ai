<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Vertex;

use Kozmonos\VertexAi\Contracts\TextGenerationProvider;
use Kozmonos\VertexAi\Contracts\VertexHttpTransportInterface;
use Kozmonos\VertexAi\Data\TextGenerationConfig;
use Kozmonos\VertexAi\Data\TextGenerationResult;
use Kozmonos\VertexAi\Support\AiModelRegistry;
use Kozmonos\VertexAi\Usage\VertexResponseMetadata;
use Kozmonos\VertexAi\Usage\VertexUsageMetadata;

final class VertexTextProvider implements TextGenerationProvider
{
    public function __construct(
        private readonly VertexHttpTransportInterface $transport,
        private readonly AiModelRegistry $models,
    ) {}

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
        $resolvedModel = $this->models->resolve('text', $modelId);
        $parts = [['text' => $userPrompt]];

        if ($imageBase64 !== null) {
            $parts[] = [
                'inlineData' => [
                    'mimeType' => 'image/png',
                    'data' => $imageBase64,
                ],
            ];
        }

        $generationConfig = [
            'responseMimeType' => $responseSchema !== [] ? 'application/json' : 'text/plain',
            'temperature' => $config !== null ? $config->temperature : 1.0,
        ];

        if ($responseSchema !== []) {
            $generationConfig['responseSchema'] = $responseSchema;
        }

        if ($config?->maxOutputTokens !== null) {
            $generationConfig['maxOutputTokens'] = $config->maxOutputTokens;
        }

        if ($config?->thinkingBudget !== null) {
            $generationConfig['thinkingConfig'] = ['thinkingBudget' => $config->thinkingBudget];
        } elseif ($config?->thinkingLevel !== null && $config->thinkingLevel !== '') {
            $generationConfig['thinkingConfig'] = ['thinkingLevel' => $config->thinkingLevel];
        }

        $body = [
            'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
            'contents' => [['role' => 'user', 'parts' => $parts]],
            'generationConfig' => $generationConfig,
        ];

        $rawResponse = $this->transport->generateContent("publishers/google/models/{$resolvedModel}", $body);
        $usage = VertexUsageMetadata::fromResponse($rawResponse);
        $responseMeta = VertexResponseMetadata::fromResponse($rawResponse);

        return new TextGenerationResult(
            text: $this->extractText($rawResponse),
            rawResponse: $rawResponse,
            inputTokens: $usage->inputTokens,
            outputTokens: $usage->outputTokens,
            finishReason: $responseMeta['finishReason'],
            candidatesTokenCount: $responseMeta['candidatesTokenCount'],
            thoughtsTokenCount: $responseMeta['thoughtsTokenCount'],
        );
    }

    /**
     * @param  array<string, mixed>  $rawResponse
     */
    private function extractText(array $rawResponse): string
    {
        $candidates = $rawResponse['candidates'] ?? null;

        if (! is_array($candidates) || $candidates === []) {
            return '';
        }

        $firstCandidate = $candidates[0];

        if (! is_array($firstCandidate)) {
            return '';
        }

        $content = $firstCandidate['content'] ?? null;

        if (! is_array($content)) {
            return '';
        }

        $parts = $content['parts'] ?? null;

        if (! is_array($parts) || $parts === []) {
            return '';
        }

        $firstPart = $parts[0];

        if (! is_array($firstPart)) {
            return '';
        }

        return is_string($firstPart['text'] ?? null) ? $firstPart['text'] : '';
    }
}
