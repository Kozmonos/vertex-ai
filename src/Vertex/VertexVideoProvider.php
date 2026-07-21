<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Vertex;

use Kozmonos\VertexAi\Contracts\VideoGenerationProvider;
use Kozmonos\VertexAi\Contracts\VertexHttpTransportInterface;
use Kozmonos\VertexAi\Data\VideoGenerationResult;
use Kozmonos\VertexAi\Support\AiModelRegistry;

final class VertexVideoProvider implements VideoGenerationProvider
{
    public function __construct(
        private readonly VertexHttpTransportInterface $transport,
        private readonly AiModelRegistry $models,
    ) {}

    public function generateVideo(
        string $prompt,
        string $modelId,
        int $durationSeconds,
        array $options = [],
    ): VideoGenerationResult {
        $resolvedModel = $this->models->resolve('video', $modelId);
        $sourceImageUrl = is_string($options['source_image_url'] ?? null) ? trim($options['source_image_url']) : '';
        $aspectRatio = is_string($options['aspect_ratio'] ?? null) ? trim($options['aspect_ratio']) : '';
        $generateAudio = (bool) ($options['generate_audio'] ?? false);

        $instance = ['prompt' => $prompt];

        if ($sourceImageUrl !== '') {
            $instance['image'] = ['gcsUri' => $sourceImageUrl];
        }

        $parameters = [
            'durationSeconds' => $durationSeconds,
            'generateAudio' => $generateAudio,
        ];

        if ($aspectRatio !== '') {
            $parameters['aspectRatio'] = $aspectRatio;
        }

        $body = [
            'instances' => [$instance],
            'parameters' => $parameters,
        ];

        $rawResponse = $this->transport->predict("publishers/google/models/{$resolvedModel}", $body);

        return new VideoGenerationResult(
            videoUrl: $this->extractVideoUri($rawResponse),
            rawResponse: $rawResponse,
            durationSeconds: $durationSeconds,
        );
    }

    /**
     * @param  array<string, mixed>  $rawResponse
     */
    private function extractVideoUri(array $rawResponse): string
    {
        $predictions = $rawResponse['predictions'] ?? null;

        if (! is_array($predictions) || $predictions === []) {
            return '';
        }

        $first = $predictions[0];

        if (! is_array($first)) {
            return '';
        }

        return is_string($first['gcsUri'] ?? null)
            ? $first['gcsUri']
            : (is_string($first['videoUri'] ?? null) ? $first['videoUri'] : '');
    }
}
