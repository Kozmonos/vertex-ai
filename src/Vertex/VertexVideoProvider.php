<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Vertex;

use Kozmonos\VertexAi\Contracts\VideoGenerationProvider;
use Kozmonos\VertexAi\Contracts\VertexHttpTransportInterface;
use Kozmonos\VertexAi\Data\VideoGenerationResult;
use Kozmonos\VertexAi\Exceptions\VertexException;
use Kozmonos\VertexAi\Support\AiModelRegistry;

/**
 * Veo on Vertex uses predictLongRunning + fetchPredictOperation (not synchronous :predict).
 *
 * @see https://cloud.google.com/vertex-ai/generative-ai/docs/video/generate-videos-from-text
 */
final class VertexVideoProvider implements VideoGenerationProvider
{
    private const int DEFAULT_POLL_SLEEP_SECONDS = 15;

    public function __construct(
        private readonly VertexHttpTransportInterface $transport,
        private readonly AiModelRegistry $models,
        private readonly int $pollTimeoutSeconds = 900,
        private readonly int $pollSleepSeconds = self::DEFAULT_POLL_SLEEP_SECONDS,
    ) {}

    public function generateVideo(
        string $prompt,
        string $modelId,
        int $durationSeconds,
        array $options = [],
    ): VideoGenerationResult {
        $resolvedModel = $this->models->resolve('video', $modelId);
        $modelResource = "publishers/google/models/{$resolvedModel}";
        $sourceImageUrl = is_string($options['source_image_url'] ?? null) ? trim($options['source_image_url']) : '';
        $sourceImageMimeType = is_string($options['source_image_mime_type'] ?? null) ? trim($options['source_image_mime_type']) : '';
        $aspectRatio = is_string($options['aspect_ratio'] ?? null) ? trim($options['aspect_ratio']) : '';
        $generateAudio = (bool) ($options['generate_audio'] ?? false);
        $storageUri = is_string($options['storage_uri'] ?? null) ? trim($options['storage_uri']) : '';

        $instance = ['prompt' => $prompt];

        if ($sourceImageUrl !== '') {
            $image = ['gcsUri' => $sourceImageUrl];

            if ($sourceImageMimeType !== '') {
                $image['mimeType'] = $sourceImageMimeType;
            }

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
