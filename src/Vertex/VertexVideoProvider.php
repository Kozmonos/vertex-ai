<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Vertex;

use Kozmonos\VertexAi\Contracts\ReferenceImageLoader;
use Kozmonos\VertexAi\Contracts\VideoGenerationProvider;
use Kozmonos\VertexAi\Contracts\VertexHttpTransportInterface;
use Kozmonos\VertexAi\Data\VideoGenerationResult;
use Kozmonos\VertexAi\Exceptions\VertexException;
use Kozmonos\VertexAi\Support\AiModelRegistry;

/**
 * Veo on Vertex uses predictLongRunning + fetchPredictOperation (not synchronous :predict).
 *
 * Source image options (image-to-video):
 * - `source_image_url`: `gs://…` → sent as `gcsUri`; otherwise loaded via {@see ReferenceImageLoader}
 *   and sent as `bytesBase64Encoded` (HTTP/MinIO/data URIs — same DX as image generation).
 * - `source_image_base64` + `source_image_mime_type`: explicit bytes override.
 * - `source_image_mime_type`: optional hint; required for `gs://` when mime cannot be guessed.
 *
 * @see https://cloud.google.com/vertex-ai/generative-ai/docs/video/generate-videos-from-text
 */
final class VertexVideoProvider implements VideoGenerationProvider
{
    private const int DEFAULT_POLL_SLEEP_SECONDS = 15;

    public function __construct(
        private readonly VertexHttpTransportInterface $transport,
        private readonly AiModelRegistry $models,
        private readonly ReferenceImageLoader $referenceImages,
        private readonly int $pollTimeoutSeconds = 900,
        private readonly int $pollSleepSeconds = self::DEFAULT_POLL_SLEEP_SECONDS,
    ) {}

    /**
     * @param  array<string, mixed>  $options
     */
    public function generateVideo(
        string $prompt,
        string $modelId,
        int $durationSeconds,
        array $options = [],
    ): VideoGenerationResult {
        $resolvedModel = $this->models->resolve('video', $modelId);
        $modelResource = "publishers/google/models/{$resolvedModel}";
        $aspectRatio = is_string($options['aspect_ratio'] ?? null) ? trim($options['aspect_ratio']) : '';
        $generateAudio = (bool) ($options['generate_audio'] ?? false);
        $storageUri = is_string($options['storage_uri'] ?? null) ? trim($options['storage_uri']) : '';

        $instance = ['prompt' => $prompt];
        $image = $this->resolveSourceImage($options);

        if ($image !== null) {
            $instance['image'] = $image;
        }

        $parameters = [
            'durationSeconds' => $durationSeconds,
            'generateAudio' => $generateAudio,
            'sampleCount' => 1,
        ];

        if ($aspectRatio !== '') {
            $parameters['aspectRatio'] = $aspectRatio;
        }

        if ($storageUri !== '') {
            $parameters['storageUri'] = $storageUri;
        }

        $body = [
            'instances' => [$instance],
            'parameters' => $parameters,
        ];

        return $this->generateVideoLongRunning(
            modelResource: $modelResource,
            body: $body,
            durationSeconds: $durationSeconds,
        );
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array{gcsUri: string, mimeType: string}|array{bytesBase64Encoded: string, mimeType: string}|null
     */
    private function resolveSourceImage(array $options): ?array
    {
        $explicitBase64 = is_string($options['source_image_base64'] ?? null) ? trim($options['source_image_base64']) : '';
        $mimeHint = is_string($options['source_image_mime_type'] ?? null) ? trim($options['source_image_mime_type']) : '';
        $sourceImageUrl = is_string($options['source_image_url'] ?? null) ? trim($options['source_image_url']) : '';

        if ($explicitBase64 !== '') {
            $mimeType = $mimeHint !== '' ? $mimeHint : 'image/png';

            return [
                'bytesBase64Encoded' => $explicitBase64,
                'mimeType' => $mimeType,
            ];
        }

        if ($sourceImageUrl === '') {
            return null;
        }

        if (str_starts_with($sourceImageUrl, 'gs://')) {
            $mimeType = $mimeHint !== '' ? $mimeHint : $this->guessMimeTypeFromPath($sourceImageUrl);

            if ($mimeType === '') {
                throw new VertexException(
                    'Veo source image mimeType is required for gs:// URIs. Pass options.source_image_mime_type (e.g. image/png).',
                );
            }

            return [
                'gcsUri' => $sourceImageUrl,
                'mimeType' => $mimeType,
            ];
        }

        $read = $this->referenceImages->read($sourceImageUrl);
        $mimeType = $mimeHint !== '' ? $mimeHint : trim($read['mime_type']);

        if ($mimeType === '') {
            throw new VertexException(
                'Veo source image mimeType is empty after loading the URL. Pass options.source_image_mime_type or use a recognizable image.',
            );
        }

        if ($read['bytes'] === '') {
            throw new VertexException('Veo source image bytes are empty after loading the URL.');
        }

        return [
            'bytesBase64Encoded' => base64_encode($read['bytes']),
            'mimeType' => $mimeType,
        ];
    }

    private function guessMimeTypeFromPath(string $path): string
    {
        $lower = strtolower($path);

        return match (true) {
            str_ends_with($lower, '.jpg'), str_ends_with($lower, '.jpeg') => 'image/jpeg',
            str_ends_with($lower, '.webp') => 'image/webp',
            str_ends_with($lower, '.gif') => 'image/gif',
            str_ends_with($lower, '.png') => 'image/png',
            default => '',
        };
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function generateVideoLongRunning(
        string $modelResource,
        array $body,
        int $durationSeconds,
    ): VideoGenerationResult {
        $start = $this->transport->predictLongRunning($modelResource, $body);
        $operationName = is_string($start['name'] ?? null) ? $start['name'] : '';

        if ($operationName === '') {
            throw new VertexException('Vertex video job did not return an operation name.');
        }

        $deadline = time() + $this->pollTimeoutSeconds;

        while (time() < $deadline) {
            $poll = $this->transport->fetchPredictOperation($modelResource, [
                'operationName' => $operationName,
            ]);

            if ($poll['done'] ?? false) {
                if (is_array($poll['error'] ?? null) && $poll['error'] !== []) {
                    $message = is_string($poll['error']['message'] ?? null)
                        ? $poll['error']['message']
                        : json_encode($poll['error'], JSON_THROW_ON_ERROR);

                    throw new VertexException("Vertex video operation failed: {$message}");
                }

                return new VideoGenerationResult(
                    videoUrl: $this->extractLongRunningVideoUri($poll),
                    rawResponse: $poll,
                    durationSeconds: $durationSeconds,
                );
            }

            sleep($this->pollSleepSeconds);
        }

        throw new VertexException("Vertex video operation timed out after {$this->pollTimeoutSeconds}s.");
    }

    /**
     * @param  array<string, mixed>  $poll
     */
    private function extractLongRunningVideoUri(array $poll): string
    {
        $response = $poll['response'] ?? null;

        if (! is_array($response)) {
            return '';
        }

        $videos = $response['videos'] ?? null;

        if (! is_array($videos) || $videos === []) {
            return '';
        }

        $first = $videos[0];

        if (! is_array($first)) {
            return '';
        }

        if (is_string($first['gcsUri'] ?? null) && $first['gcsUri'] !== '') {
            return $first['gcsUri'];
        }

        $encoded = is_string($first['bytesBase64Encoded'] ?? null) ? $first['bytesBase64Encoded'] : '';

        if ($encoded !== '') {
            $mimeType = is_string($first['mimeType'] ?? null) && $first['mimeType'] !== ''
                ? $first['mimeType']
                : 'video/mp4';

            return "data:{$mimeType};base64,{$encoded}";
        }

        return '';
    }
}
