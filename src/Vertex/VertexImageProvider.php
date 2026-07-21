<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Vertex;

use Kozmonos\VertexAi\Contracts\ImageGenerationProvider;
use Kozmonos\VertexAi\Contracts\ReferenceImageLoader;
use Kozmonos\VertexAi\Contracts\VertexHttpTransportInterface;
use Kozmonos\VertexAi\Data\ImageGenerationResult;
use Kozmonos\VertexAi\Support\AiModelRegistry;

final class VertexImageProvider implements ImageGenerationProvider
{
    public function __construct(
        private readonly VertexHttpTransportInterface $transport,
        private readonly AiModelRegistry $models,
        private readonly ReferenceImageLoader $referenceImages,
    ) {}

    /**
     * @param  array<string, mixed>  $options
     */
    public function generateImage(
        string $prompt,
        string $modelId,
        string $aspectRatio,
        array $options = [],
    ): ImageGenerationResult {
        $resolvedModel = $this->models->resolve('image', $modelId);
        $systemPrompt = is_string($options['system_prompt'] ?? null) ? trim($options['system_prompt']) : '';
        $referenceUrls = $this->normalizeReferenceUrls($options['reference_image_urls'] ?? null);

        if ($this->models->isGeminiImageModel($resolvedModel)) {
            return $this->generateGeminiImage($prompt, $resolvedModel, $aspectRatio, $systemPrompt, $referenceUrls);
        }

        return $this->generateImagenImage($prompt, $resolvedModel, $aspectRatio, $referenceUrls);
    }

    /**
     * @param  list<string>  $referenceUrls
     */
    private function generateImagenImage(string $prompt, string $apiModel, string $aspectRatio, array $referenceUrls): ImageGenerationResult
    {
        $instance = ['prompt' => $this->promptWithReferenceTokens($prompt, count($referenceUrls))];

        if ($referenceUrls !== []) {
            $instance['referenceImages'] = $this->imagenReferenceImages($referenceUrls);
        }

        $body = [
            'instances' => [$instance],
            'parameters' => ['aspectRatio' => $aspectRatio, 'sampleCount' => 1],
        ];

        $rawResponse = $this->transport->predict("publishers/google/models/{$apiModel}", $body);
        $prediction = $this->firstPrediction($rawResponse);
        $imageBase64 = $prediction['bytesBase64Encoded'] ?? null;

        return new ImageGenerationResult(
            imageUrl: is_string($imageBase64) ? "data:image/png;base64,{$imageBase64}" : '',
            rawResponse: $rawResponse,
            imageBase64: is_string($imageBase64) ? $imageBase64 : null,
        );
    }

    /**
     * @param  list<string>  $referenceUrls
     */
    private function generateGeminiImage(
        string $prompt,
        string $apiModel,
        string $aspectRatio,
        string $systemPrompt,
        array $referenceUrls,
    ): ImageGenerationResult {
        $parts = [['text' => $prompt]];

        foreach ($referenceUrls as $url) {
            $image = $this->encodedReferenceImage($url);
            $parts[] = [
                'inlineData' => [
                    'mimeType' => $image['mime_type'],
                    'data' => $image['base64'],
                ],
            ];
        }

        $body = [
            'contents' => [['role' => 'user', 'parts' => $parts]],
            'generationConfig' => [
                'temperature' => 1,
                'topP' => 0.95,
                'maxOutputTokens' => 32768,
                'responseModalities' => ['TEXT', 'IMAGE'],
                'imageConfig' => [
                    'aspectRatio' => $aspectRatio === '4:5' ? '3:4' : $aspectRatio,
                    'imageSize' => '1K',
                ],
            ],
        ];

        if ($systemPrompt !== '') {
            $body['systemInstruction'] = ['parts' => [['text' => $systemPrompt]]];
        }

        $rawResponse = $this->transport->generateContent("publishers/google/models/{$apiModel}", $body);
        $imageBase64 = $this->extractGeminiImageBase64($rawResponse);

        return new ImageGenerationResult(
            imageUrl: $imageBase64 !== '' ? "data:image/png;base64,{$imageBase64}" : '',
            rawResponse: $rawResponse,
            imageBase64: $imageBase64 !== '' ? $imageBase64 : null,
        );
    }

    /**
     * @param  list<string>  $referenceUrls
     * @return list<array<string, mixed>>
     */
    private function imagenReferenceImages(array $referenceUrls): array
    {
        $images = [];

        foreach ($referenceUrls as $index => $url) {
            $image = $this->encodedReferenceImage($url);
            $images[] = [
                'referenceType' => 'REFERENCE_TYPE_SUBJECT',
                'referenceId' => $index + 1,
                'referenceImage' => [
                    'bytesBase64Encoded' => $image['base64'],
                    'mimeType' => $image['mime_type'],
                ],
                'subjectImageConfig' => [
                    'subjectType' => 'SUBJECT_TYPE_PERSON',
                    'subjectDescription' => 'character reference '.($index + 1),
                ],
            ];
        }

        return $images;
    }

    /**
     * @return array{mime_type: string, base64: string}
     */
    private function encodedReferenceImage(string $url): array
    {
        $read = $this->referenceImages->read($url);

        return [
            'mime_type' => $read['mime_type'],
            'base64' => base64_encode($read['bytes']),
        ];
    }

    private function promptWithReferenceTokens(string $prompt, int $referenceCount): string
    {
        if ($referenceCount < 1) {
            return $prompt;
        }

        $tokens = [];

        for ($i = 1; $i <= $referenceCount; $i++) {
            $tokens[] = "[{$i}]";
        }

        return trim($prompt."\n\nUse character appearance from reference image(s) ".implode(', ', $tokens).'.');
    }

    /**
     * @return list<string>
     */
    private function normalizeReferenceUrls(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $urls = [];

        foreach ($value as $url) {
            if (is_string($url) && $url !== '') {
                $urls[] = $url;
            }
        }

        return array_values(array_unique($urls));
    }

    /**
     * @param  array<string, mixed>  $rawResponse
     */
    private function extractGeminiImageBase64(array $rawResponse): string
    {
        $candidates = $rawResponse['candidates'] ?? null;

        if (! is_array($candidates) || ! isset($candidates[0]) || ! is_array($candidates[0])) {
            return '';
        }

        $content = $candidates[0]['content'] ?? null;
        $parts = is_array($content) ? $content['parts'] ?? null : null;

        if (! is_array($parts)) {
            return '';
        }

        foreach ($parts as $part) {
            if (! is_array($part)) {
                continue;
            }

            $inlineData = $part['inlineData'] ?? null;
            $data = is_array($inlineData) ? $inlineData['data'] ?? null : null;

            if (is_string($data) && $data !== '') {
                return $data;
            }
        }

        return '';
    }

    /**
     * @param  array<string, mixed>  $rawResponse
     * @return array<string, mixed>
     */
    private function firstPrediction(array $rawResponse): array
    {
        $predictions = $rawResponse['predictions'] ?? null;

        if (! is_array($predictions) || ! isset($predictions[0]) || ! is_array($predictions[0])) {
            return [];
        }

        /** @var array<string, mixed> $prediction */
        $prediction = $predictions[0];

        return $prediction;
    }
}
