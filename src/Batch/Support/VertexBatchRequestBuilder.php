<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Batch\Support;

use Kozmonos\VertexAi\Contracts\ReferenceImageLoader;

final class VertexBatchRequestBuilder
{
    /**
     * @param  list<array{fileUri: string, mimeType: string}>  $referenceFileData
     * @return array<string, mixed>
     */
    public static function geminiImage(
        string $systemPrompt,
        string $userPrompt,
        string $aspectRatio,
        array $referenceFileData = [],
        bool $disableSafetyFilters = false,
    ): array {
        $mergedPrompt = trim($systemPrompt) !== ''
            ? trim($systemPrompt."\n\n".$userPrompt)
            : trim($userPrompt);

        $parts = [['text' => $mergedPrompt]];

        foreach ($referenceFileData as $reference) {
            $fileUri = $reference['fileUri'];
            $mimeType = $reference['mimeType'];

            if ($fileUri === '' || $mimeType === '') {
                continue;
            }

            $parts[] = [
                'fileData' => [
                    'fileUri' => $fileUri,
                    'mimeType' => $mimeType,
                ],
            ];
        }

        $request = [
            'contents' => [['role' => 'user', 'parts' => $parts]],
            'generationConfig' => [
                'responseModalities' => ['TEXT', 'IMAGE'],
                'imageConfig' => [
                    'aspectRatio' => $aspectRatio === '4:5' ? '3:4' : $aspectRatio,
                ],
            ],
        ];

        if ($disableSafetyFilters) {
            $request['safetySettings'] = self::disabledSafetySettings();
        }

        return $request;
    }

    /**
     * @param  list<string>  $referenceUrls
     * @return array<string, mixed>
     */
    public static function imagenPredict(
        string $prompt,
        string $aspectRatio,
        array $referenceUrls = [],
        ?ReferenceImageLoader $referenceImages = null,
    ): array {
        $instance = [
            'prompt' => self::promptWithReferenceTokens($prompt, count($referenceUrls)),
        ];

        if ($referenceUrls !== [] && $referenceImages !== null) {
            $instance['referenceImages'] = self::imagenReferenceImages($referenceUrls, $referenceImages);
        }

        return [
            'instances' => [$instance],
            'parameters' => [
                'aspectRatio' => $aspectRatio,
                'sampleCount' => 1,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function geminiTts(
        string $text,
        string $voiceName,
        string $languageCode = 'en-US',
        ?string $instruction = null,
    ): array {
        $prompt = $instruction !== null && trim($instruction) !== ''
            ? trim($instruction)."\n\n".$text
            : $text;

        return [
            'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'responseModalities' => ['AUDIO'],
                'speechConfig' => [
                    'voiceConfig' => [
                        'prebuiltVoiceConfig' => ['voiceName' => $voiceName],
                    ],
                    'languageCode' => $languageCode,
                ],
            ],
        ];
    }

    /**
     * @return list<array{category: string, threshold: string}>
     */
    private static function disabledSafetySettings(): array
    {
        return [
            ['category' => 'HARM_CATEGORY_HATE_SPEECH', 'threshold' => 'OFF'],
            ['category' => 'HARM_CATEGORY_DANGEROUS_CONTENT', 'threshold' => 'OFF'],
            ['category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT', 'threshold' => 'OFF'],
            ['category' => 'HARM_CATEGORY_HARASSMENT', 'threshold' => 'OFF'],
        ];
    }

    /**
     * @param  list<string>  $referenceUrls
     * @return list<array<string, mixed>>
     */
    private static function imagenReferenceImages(array $referenceUrls, ReferenceImageLoader $loader): array
    {
        $images = [];

        foreach ($referenceUrls as $index => $url) {
            $read = $loader->read($url);
            $image = [
                'mime_type' => $read['mime_type'],
                'base64' => base64_encode($read['bytes']),
            ];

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

    private static function promptWithReferenceTokens(string $prompt, int $referenceCount): string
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
}
