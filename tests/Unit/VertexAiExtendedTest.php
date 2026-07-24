<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Kozmonos\VertexAi\Batch\Support\VertexBatchJobState;
use Kozmonos\VertexAi\Exceptions\VertexException;
use Kozmonos\VertexAi\Google\GoogleCloudTtsProvider;
use Kozmonos\VertexAi\Infrastructure\Auth\StaticAccessTokenProvider;
use Kozmonos\VertexAi\Infrastructure\Batch\FakeBatchJobGateway;
use Kozmonos\VertexAi\Infrastructure\Gcs\InMemoryGcsObjectStore;
use Kozmonos\VertexAi\Infrastructure\Http\VertexHttpTransport;
use Kozmonos\VertexAi\Support\ArrayTtsVoiceCatalog;
use Kozmonos\VertexAi\Support\TtsHttpRetry;
use Kozmonos\VertexAi\Usage\UsageMetrics;
use Kozmonos\VertexAi\Usage\VertexUsageMetadata;
use Kozmonos\VertexAi\Vertex\VertexBatchService;
use Kozmonos\VertexAi\Vertex\VertexConfig;
use Kozmonos\VertexAi\Vertex\VertexGeminiTtsProvider;
use Kozmonos\VertexAi\Vertex\VertexVideoProvider;
use Kozmonos\VertexAi\Support\AiModelRegistry;
use Kozmonos\VertexAi\Contracts\VertexHttpTransportInterface;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;

it('identifies terminal vertex batch states', function (): void {
    expect(VertexBatchJobState::isTerminal('JOB_STATE_SUCCEEDED'))->toBeTrue()
        ->and(VertexBatchJobState::isTerminal('JOB_STATE_FAILED'))->toBeTrue()
        ->and(VertexBatchJobState::isTerminal('JOB_STATE_CANCELLED'))->toBeTrue()
        ->and(VertexBatchJobState::isTerminal('JOB_STATE_PAUSED'))->toBeTrue()
        ->and(VertexBatchJobState::isTerminal('JOB_STATE_RUNNING'))->toBeFalse()
        ->and(VertexBatchJobState::isTerminal(null))->toBeFalse();
});

it('identifies active succeeded cancelled and failed states', function (): void {
    expect(VertexBatchJobState::isActive(null))->toBeTrue()
        ->and(VertexBatchJobState::isActive('JOB_STATE_RUNNING'))->toBeTrue()
        ->and(VertexBatchJobState::isSucceeded('JOB_STATE_SUCCEEDED'))->toBeTrue()
        ->and(VertexBatchJobState::isCancelled('JOB_STATE_CANCELLED'))->toBeTrue()
        ->and(VertexBatchJobState::isFailedOrPaused('JOB_STATE_FAILED'))->toBeTrue()
        ->and(VertexBatchJobState::isFailedOrPaused('JOB_STATE_PAUSED'))->toBeTrue();
});

it('retries vertex http transport on 429 before succeeding', function () {
    $config = makeTestVertexConfig();
    $mock = new MockHandler([
        new Response(429, [], '{"error":{"message":"rate limited"}}'),
        new Response(200, [], json_encode([
            'candidates' => [[
                'content' => ['parts' => [['text' => 'ok']]],
            ]],
        ], JSON_THROW_ON_ERROR)),
    ]);
    $client = new Client(['handler' => HandlerStack::create($mock)]);
    $transport = new VertexHttpTransport($config, new StaticAccessTokenProvider('token'), $client);

    $response = $transport->generateContent('publishers/google/models/gemini-2.5-flash', [
        'contents' => [['role' => 'user', 'parts' => [['text' => 'hi']]]],
    ]);

    expect($response['candidates'][0]['content']['parts'][0]['text'])->toBe('ok');
});

it('discovers nested predictions jsonl under the output prefix', function () {
    $config = makeTestVertexConfig();
    $gcs = new InMemoryGcsObjectStore('test-batch-bucket');
    $gcs->put(
        'test-batch-bucket',
        'batch-output/job-2/prediction-model-2026/predictions.jsonl',
        '{"key":"item-2"}',
    );
    $service = new VertexBatchService($config, $gcs, new FakeBatchJobGateway());

    $content = $service->downloadOutputJsonl('gs://test-batch-bucket/batch-output/job-2/');

    expect($content)->toContain('"key":"item-2"');
});

it('cancels a vertex batch job through the gateway', function () {
    $config = makeTestVertexConfig();
    $gcs = new InMemoryGcsObjectStore('test-batch-bucket');
    $gateway = new FakeBatchJobGateway();
    $jobName = 'projects/demo-project/locations/us-central1/batchPredictionJobs/456';
    $gateway->setStatus($jobName, ['name' => $jobName, 'state' => 'JOB_STATE_RUNNING']);
    $service = new VertexBatchService($config, $gcs, $gateway);

    $service->cancel($jobName);

    expect(true)->toBeTrue();
});

it('surfaces gateway cancel errors as vertex exceptions', function () {
    $config = makeTestVertexConfig();
    $gcs = new InMemoryGcsObjectStore('test-batch-bucket');
    $gateway = new FakeBatchJobGateway();
    $jobName = 'projects/demo-project/locations/us-central1/batchPredictionJobs/123';
    $gateway->setStatus($jobName, ['name' => $jobName, 'state' => 'JOB_STATE_RUNNING', 'error' => 'Already cancelled']);
    $service = new VertexBatchService($config, $gcs, $gateway);

    expect(fn () => $service->cancel($jobName))->toThrow(VertexException::class, 'Already cancelled');
});

it('retries google tts requests on 429 before succeeding', function () {
    $attempts = 0;
    $mock = new MockHandler([
        new Response(429, [], '{"error":{"code":429}}'),
        new Response(429, [], '{"error":{"code":429}}'),
        new Response(200, [], json_encode(['audioContent' => 'QUFB'], JSON_THROW_ON_ERROR)),
    ]);
    $client = new Client(['handler' => HandlerStack::create($mock)]);
    $provider = new GoogleCloudTtsProvider(
        tokenProvider: new StaticAccessTokenProvider('token'),
        voices: new ArrayTtsVoiceCatalog([[
            'id' => 'en-US-Neural2-C',
            'voice_id' => 'en-US-Neural2-C',
            'language' => 'en-US',
            'speed' => 1.0,
        ]]),
        endpoint: 'https://texttospeech.googleapis.com/v1/text:synthesize',
        maxAttempts: 3,
        retrySleepMs: 0,
        client: $client,
    );

    $result = $provider->synthesize('Hello', 'en-US-Neural2-C');

    expect($result->audioBase64)->toBe('QUFB');
});

it('marks 429 responses as retryable for tts', function () {
    expect(TtsHttpRetry::isRetryableResponse(new Response(429)))->toBeTrue()
        ->and(TtsHttpRetry::isRetryableResponse(new Response(500)))->toBeTrue()
        ->and(TtsHttpRetry::isRetryableResponse(new Response(400)))->toBeFalse();
});

it('parses vertex usage metadata from responses', function () {
    $usage = VertexUsageMetadata::fromResponse([
        'usageMetadata' => [
            'promptTokenCount' => 10,
            'candidatesTokenCount' => 4,
            'thoughtsTokenCount' => 1,
        ],
    ]);

    expect($usage)->toBeInstanceOf(UsageMetrics::class)
        ->and($usage->inputTokens)->toBe(10)
        ->and($usage->outputTokens)->toBe(5);
});

it('resolves api endpoints per location and parses resource locations', function () {
    $config = new VertexConfig(
        projectId: 'demo-project',
        location: 'global',
        credentialsPath: sys_get_temp_dir().'/unused.json',
        apiEndpointTemplate: 'https://{location}-aiplatform.googleapis.com',
        batch: \Kozmonos\VertexAi\Vertex\VertexBatchConfig::fromArray([]),
        http: \Kozmonos\VertexAi\Vertex\VertexHttpConfig::fromArray([]),
    );

    expect($config->resolvedApiEndpoint())->toBe('https://aiplatform.googleapis.com')
        ->and($config->resolvedApiEndpointForLocation('us-central1'))
        ->toBe('https://us-central1-aiplatform.googleapis.com')
        ->and(VertexConfig::parseLocationFromResourceName(
            'projects/demo/locations/us-central1/batchPredictionJobs/42',
        ))->toBe('us-central1');
});

it('tracks image and duration usage metrics', function () {
    $usage = new UsageMetrics(imageCount: 1, durationSeconds: 8.0, withAudio: false);

    expect($usage->hasBillableUnits())->toBeTrue()
        ->and($usage->toStorageArray())->toBe([
            'image_count' => 1,
            'duration_seconds' => 8.0,
            'with_audio' => false,
        ]);
});

it('uses the global cloud text to speech endpoint for gemini tts when vertex location is global', function () {
    $history = [];
    $stack = HandlerStack::create(new MockHandler([
        new Response(200, [], json_encode(['audioContent' => 'QUFB'], JSON_THROW_ON_ERROR)),
    ]));
    $stack->push(Middleware::history($history));

    $config = VertexConfig::fromArray([
        'vertex' => [
            'project_id' => 'demo',
            'location' => 'global',
            'credentials_path' => '',
            'batch' => ['gcs_bucket' => ''],
        ],
    ]);

    $provider = new VertexGeminiTtsProvider(
        tokenProvider: new StaticAccessTokenProvider('token'),
        voices: new ArrayTtsVoiceCatalog([[
            'id' => 'vertex-achernar',
            'provider' => 'vertex',
            'model' => 'gemini-3.1-flash-tts-preview',
            'voice_id' => 'Achernar',
            'language' => 'en',
            'locale' => 'en-US',
            'speed' => 1.0,
        ]]),
        config: $config,
        client: new Client(['handler' => $stack]),
    );

    $provider->synthesize('hello', 'vertex-achernar');

    /** @var Request $request */
    $request = $history[0]['request'];

    expect((string) $request->getUri())->toBe('https://texttospeech.googleapis.com/v1/text:synthesize');
});

it('polls veo predict long running operations until a gcs uri is returned', function () {
    $transport = new class implements VertexHttpTransportInterface
    {
        public int $fetchCalls = 0;

        public function generateContent(string $modelResource, array $body): array
        {
            return [];
        }

        public function predict(string $modelResource, array $body): array
        {
            return [];
        }

        public function predictLongRunning(string $modelResource, array $body): array
        {
            expect($modelResource)->toBe('publishers/google/models/veo-3.1-fast-generate-001')
                ->and($body['instances'][0]['prompt'])->toBe('A red balloon')
                ->and($body['parameters']['storageUri'])->toBe('gs://bucket/veo-output/')
                ->and($body['parameters']['durationSeconds'])->toBe(4)
                ->and($body['parameters']['sampleCount'])->toBe(1);

            return [
                'name' => 'projects/demo/locations/us-central1/publishers/google/models/veo-3.1-fast-generate-001/operations/op-1',
            ];
        }

        public function fetchPredictOperation(string $modelResource, array $body): array
        {
            $this->fetchCalls++;

            return [
                'done' => true,
                'response' => [
                    'videos' => [
                        ['gcsUri' => 'gs://bucket/veo-output/sample_0.mp4', 'mimeType' => 'video/mp4'],
                    ],
                ],
            ];
        }
    };

    $registry = new AiModelRegistry(require dirname(__DIR__, 2).'/config/vertex-ai.php');
    $loader = new class implements \Kozmonos\VertexAi\Contracts\ReferenceImageLoader
    {
        public function read(string $url): array
        {
            throw new \RuntimeException("Unexpected reference image load for [{$url}].");
        }
    };
    $provider = new VertexVideoProvider($transport, $registry, $loader, pollSleepSeconds: 0);

    $result = $provider->generateVideo(
        prompt: 'A red balloon',
        modelId: 'veo-3.1-fast-vertex',
        durationSeconds: 4,
        options: [
            'aspect_ratio' => '16:9',
            'storage_uri' => 'gs://bucket/veo-output/',
        ],
    );

    expect($result->videoUrl)->toBe('gs://bucket/veo-output/sample_0.mp4')
        ->and($transport->fetchCalls)->toBe(1);
});

it('sends http source images as bytesBase64Encoded with mimeType', function (): void {
    $transport = new class implements VertexHttpTransportInterface
    {
        /** @var array<string, mixed>|null */
        public ?array $captured = null;

        public function generateContent(string $modelResource, array $body): array
        {
            return [];
        }

        public function streamGenerateContent(string $modelResource, array $body): array
        {
            return [];
        }

        public function predict(string $modelResource, array $body): array
        {
            return [];
        }

        public function predictLongRunning(string $modelResource, array $body): array
        {
            $this->captured = $body;

            return [
                'name' => 'projects/demo/locations/us-central1/publishers/google/models/veo-3.1-fast-generate-001/operations/op-img',
            ];
        }

        public function fetchPredictOperation(string $modelResource, array $body): array
        {
            return [
                'done' => true,
                'response' => [
                    'videos' => [
                        ['gcsUri' => 'gs://bucket/veo-output/from-image.mp4', 'mimeType' => 'video/mp4'],
                    ],
                ],
            ];
        }
    };

    $loader = new class implements \Kozmonos\VertexAi\Contracts\ReferenceImageLoader
    {
        public function read(string $url): array
        {
            expect($url)->toBe('https://cdn.example.com/frame.png');

            return [
                'mime_type' => 'image/png',
                'bytes' => 'png-bytes',
            ];
        }
    };

    $registry = new AiModelRegistry(require dirname(__DIR__, 2).'/config/vertex-ai.php');
    $provider = new VertexVideoProvider($transport, $registry, $loader, pollSleepSeconds: 0);

    $provider->generateVideo(
        prompt: 'Slow pan',
        modelId: 'veo-3.1-fast-vertex',
        durationSeconds: 4,
        options: [
            'source_image_url' => 'https://cdn.example.com/frame.png',
        ],
    );

    expect($transport->captured['instances'][0]['image'] ?? null)->toBe([
        'bytesBase64Encoded' => base64_encode('png-bytes'),
        'mimeType' => 'image/png',
    ]);
});

it('sends gs:// source images as gcsUri with mimeType', function (): void {
    $transport = new class implements VertexHttpTransportInterface
    {
        /** @var array<string, mixed>|null */
        public ?array $captured = null;

        public function generateContent(string $modelResource, array $body): array
        {
            return [];
        }

        public function streamGenerateContent(string $modelResource, array $body): array
        {
            return [];
        }

        public function predict(string $modelResource, array $body): array
        {
            return [];
        }

        public function predictLongRunning(string $modelResource, array $body): array
        {
            $this->captured = $body;

            return [
                'name' => 'projects/demo/locations/us-central1/publishers/google/models/veo-3.1-fast-generate-001/operations/op-gcs',
            ];
        }

        public function fetchPredictOperation(string $modelResource, array $body): array
        {
            return [
                'done' => true,
                'response' => [
                    'videos' => [
                        ['gcsUri' => 'gs://bucket/veo-output/from-gcs.mp4', 'mimeType' => 'video/mp4'],
                    ],
                ],
            ];
        }
    };

    $loader = new class implements \Kozmonos\VertexAi\Contracts\ReferenceImageLoader
    {
        public function read(string $url): array
        {
            throw new \RuntimeException('gs:// URIs must not be loaded via ReferenceImageLoader.');
        }
    };

    $registry = new AiModelRegistry(require dirname(__DIR__, 2).'/config/vertex-ai.php');
    $provider = new VertexVideoProvider($transport, $registry, $loader, pollSleepSeconds: 0);

    $provider->generateVideo(
        prompt: 'Slow pan',
        modelId: 'veo-3.1-fast-vertex',
        durationSeconds: 4,
        options: [
            'source_image_url' => 'gs://bucket/refs/frame.png',
        ],
    );

    expect($transport->captured['instances'][0]['image'] ?? null)->toBe([
        'gcsUri' => 'gs://bucket/refs/frame.png',
        'mimeType' => 'image/png',
    ]);
});

it('fails fast when gs:// source image mimeType cannot be resolved', function (): void {
    $transport = new class implements VertexHttpTransportInterface
    {
        public function generateContent(string $modelResource, array $body): array
        {
            return [];
        }

        public function streamGenerateContent(string $modelResource, array $body): array
        {
            return [];
        }

        public function predict(string $modelResource, array $body): array
        {
            return [];
        }

        public function predictLongRunning(string $modelResource, array $body): array
        {
            throw new \RuntimeException('Should not reach Vertex.');
        }

        public function fetchPredictOperation(string $modelResource, array $body): array
        {
            return [];
        }
    };

    $loader = new class implements \Kozmonos\VertexAi\Contracts\ReferenceImageLoader
    {
        public function read(string $url): array
        {
            return ['mime_type' => '', 'bytes' => ''];
        }
    };

    $registry = new AiModelRegistry(require dirname(__DIR__, 2).'/config/vertex-ai.php');
    $provider = new VertexVideoProvider($transport, $registry, $loader, pollSleepSeconds: 0);

    $provider->generateVideo(
        prompt: 'Slow pan',
        modelId: 'veo-3.1-fast-vertex',
        durationSeconds: 4,
        options: [
            'source_image_url' => 'gs://bucket/refs/frame',
        ],
    );
})->throws(VertexException::class, 'mimeType is required for gs://');
