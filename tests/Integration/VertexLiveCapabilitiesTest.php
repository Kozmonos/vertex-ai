<?php

declare(strict_types=1);

use Kozmonos\VertexAi\Batch\Support\VertexBatchJobState;
use Kozmonos\VertexAi\Batch\Support\VertexBatchJsonl;
use Kozmonos\VertexAi\Exceptions\VertexException;

beforeEach(function (): void {
    skipUnlessIntegrationEnvConfigured();
});

describe('Vertex live TTS', function (): void {
    it('synthesizes a short mp3 clip with google cloud tts', function (): void {
        $result = liveGoogleTtsProvider()->synthesize('hi', 'en-US-Standard-A');

        expect($result->audioBase64)->not->toBeNull()
            ->and(strlen((string) $result->audioBase64))->toBeGreaterThan(100);
    })->group('integration');

    it('synthesizes a short wav clip with a vertex gemini voice', function (): void {
        $result = liveVertexGeminiTtsProvider()->synthesize('hi', 'vertex-achernar');

        expect($result->audioBase64)->not->toBeNull()
            ->and(strlen((string) $result->audioBase64))->toBeGreaterThan(100);
    })->group('integration');
})->group('integration');

describe('Vertex live STT', function (): void {
    beforeEach(function (): void {
        skipUnlessDeepgramConfigured();
    });

    it('transcribes audio synthesized by google tts', function (): void {
        $speech = liveGoogleTtsProvider()->synthesize('hello', 'en-US-Standard-A');

        expect($speech->audioBase64)->not->toBeNull();

        $audioBytes = base64_decode((string) $speech->audioBase64, true);

        expect($audioBytes)->not->toBeFalse();

        $transcript = liveDeepgramSttProvider()->transcribeContents($audioBytes, 'audio/mpeg');

        expect(mb_strtolower(trim($transcript->transcript)))->toContain('hello');
    })->group('integration');

    it('transcribes audio synthesized by vertex gemini tts', function (): void {
        $speech = liveVertexGeminiTtsProvider()->synthesize('hello', 'vertex-achernar');

        expect($speech->audioBase64)->not->toBeNull();

        $audioBytes = base64_decode((string) $speech->audioBase64, true);

        expect($audioBytes)->not->toBeFalse();

        $transcript = liveDeepgramSttProvider()->transcribeContents($audioBytes, 'audio/wav');

        expect(mb_strtolower(trim($transcript->transcript)))->toContain('hello');
    })->group('integration');
})->group('integration');

describe('Vertex live image', function (): void {
    it('generates an image on demand with a reference input', function (): void {
        try {
            $result = liveImageProvider()->generateImage(
                prompt: liveImageGenerationPrompt(),
                modelId: liveImageModelKey(),
                aspectRatio: '1:1',
                options: [
                    'reference_image_urls' => [liveFixtureDataUri('red-square.png')],
                ],
            );
        } catch (VertexException $exception) {
            skipIfImageGenerationUnavailable($exception);

            throw $exception;
        }

        expect($result->imageBase64)->not->toBeNull()
            ->and(strlen((string) $result->imageBase64))->toBeGreaterThan(1000);
    })->group('integration', 'slow');
})->group('integration');

describe('Vertex live batch', function (): void {
    beforeEach(function (): void {
        skipUnlessBatchConfigured();
    });

    it('submits polls and reads a vision batch job with a staged reference image', function (): void {
        $service = liveBatchService();
        $submission = $service->submitBatchJob(
            jsonlContent: VertexBatchJsonl::encode([liveCheapBatchVisionLine()]),
            modelResource: liveBatchModelResource(),
            displayName: 'vertex-ai-live-vision-smoke',
        );

        expect($submission['vertex_job_name'])->toContain('batchPredictionJobs/');

        $status = pollLiveBatchJob($service, $submission['vertex_job_name']);

        expect($status['state'] ?? null)->toBe(VertexBatchJobState::SUCCEEDED);

        $output = $service->downloadOutputJsonl($submission['output_gcs_uri_prefix']);

        expect($output)->toMatch('/red|crimson|scarlet|maroon|burgundy|orange/i');
    })->group('integration', 'slow');

    it('submits polls and reads an image generation batch job with a reference input', function (): void {
        $service = liveBatchImageService();

        try {
            $submission = $service->submitBatchJob(
                jsonlContent: VertexBatchJsonl::encode([liveCheapBatchImageLine()]),
                modelResource: liveBatchImageModelResource(),
                displayName: 'vertex-ai-live-image-smoke',
            );
        } catch (VertexException $exception) {
            skipIfImageGenerationUnavailable($exception);

            throw $exception;
        }

        expect($submission['vertex_job_name'])->toContain('batchPredictionJobs/');

        $status = pollLiveBatchJob($service, $submission['vertex_job_name']);

        expect($status['state'] ?? null)->toBe(VertexBatchJobState::SUCCEEDED);

        assertLiveBatchOutputContainsGeneratedImage(
            $service->downloadOutputJsonl($submission['output_gcs_uri_prefix']),
        );
    })->group('integration', 'slow');
})->group('integration');

describe('Vertex live video', function (): void {
    beforeEach(function (): void {
        skipUnlessBatchConfigured();
    });

    it('generates a short text to video clip via predict long running', function (): void {
        try {
            $result = liveVideoProvider()->generateVideo(
                prompt: liveVideoGenerationPrompt(),
                modelId: liveVideoModelKey(),
                durationSeconds: 4,
                options: [
                    'aspect_ratio' => '16:9',
                    'generate_audio' => false,
                    'storage_uri' => liveVideoStorageUriPrefix(),
                ],
            );
        } catch (VertexException $exception) {
            skipIfVideoGenerationUnavailable($exception);

            throw $exception;
        }

        expect($result->videoUrl)->toStartWith('gs://')
            ->and($result->durationSeconds)->toBe(4);
    })->group('integration', 'slow');
})->group('integration');
