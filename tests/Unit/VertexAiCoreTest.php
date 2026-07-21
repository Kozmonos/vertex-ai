<?php

declare(strict_types=1);

use Kozmonos\VertexAi\Batch\Dispatch\AiBatchDispatchModeResolver;
use Kozmonos\VertexAi\Batch\Support\ImagenPredictBatchLine;
use Kozmonos\VertexAi\Batch\Support\VertexBatchRequestBuilder;
use Kozmonos\VertexAi\Enums\AiBatchDispatchMode;
use Kozmonos\VertexAi\Enums\AiCapability;
use Kozmonos\VertexAi\Infrastructure\Batch\FakeBatchJobGateway;
use Kozmonos\VertexAi\Infrastructure\Gcs\InMemoryGcsObjectStore;
use Kozmonos\VertexAi\Support\AiModelRegistry;
use Kozmonos\VertexAi\Support\PackageConfig;
use Kozmonos\VertexAi\Vertex\VertexBatchService;
use Kozmonos\VertexAi\Vertex\VertexConfig;

it('resolves on-demand for a single prompt', function () {
    $resolver = new AiBatchDispatchModeResolver;

    expect($resolver->resolve(AiCapability::Image, 1, 'vertex-imagen-3'))
        ->toBe(AiBatchDispatchMode::OnDemand)
        ->and($resolver->resolve(AiCapability::Video, 1, 'veo-3.1-fast-vertex'))
        ->toBe(AiBatchDispatchMode::OnDemand);
});

it('resolves vertex batch for imagen bulk images', function () {
    $resolver = new AiBatchDispatchModeResolver;

    expect($resolver->resolve(AiCapability::Image, 3, 'vertex-imagen-3'))
        ->toBe(AiBatchDispatchMode::VertexBatch);
});

it('resolves queue batch for video bulk and vertex batch for image and text bulk', function () {
    $resolver = new AiBatchDispatchModeResolver;

    expect($resolver->resolve(AiCapability::Image, 3, 'vertex-gemini-3.1-flash-image'))
        ->toBe(AiBatchDispatchMode::VertexBatch)
        ->and($resolver->resolve(AiCapability::Video, 2, 'veo-3.1-fast-vertex'))
        ->toBe(AiBatchDispatchMode::QueueBatch)
        ->and($resolver->resolve(AiCapability::Text, 2, 'vertex-gemini-3.1-pro'))
        ->toBe(AiBatchDispatchMode::VertexBatch);
});

it('builds imagen predict batch lines', function () {
    $line = ImagenPredictBatchLine::build('item-1', 'A red balloon', '16:9');

    expect($line->key)->toBe('item-1')
        ->and($line->request['instances'][0]['prompt'])->toBe('A red balloon')
        ->and($line->request['parameters']['aspectRatio'])->toBe('16:9');
});

it('builds minimal gemini image batch requests with merged prompts and default safety', function () {
    $request = VertexBatchRequestBuilder::geminiImage(
        systemPrompt: 'System guidance',
        userPrompt: 'User scene',
        aspectRatio: '16:9',
    );

    expect($request)->not->toHaveKey('systemInstruction')
        ->and($request['contents'][0]['parts'][0]['text'])->toBe("System guidance\n\nUser scene")
        ->and($request['generationConfig'])->toBe([
            'responseModalities' => ['TEXT', 'IMAGE'],
            'imageConfig' => ['aspectRatio' => '16:9'],
        ])
        ->and($request['safetySettings'] ?? null)->toBeNull();
});

it('can disable gemini image batch safety filters explicitly', function () {
    $request = VertexBatchRequestBuilder::geminiImage(
        systemPrompt: 'System guidance',
        userPrompt: 'User scene',
        aspectRatio: '16:9',
        disableSafetyFilters: true,
    );

    expect($request['safetySettings'])->toHaveCount(4)
        ->and(array_unique(array_column($request['safetySettings'], 'threshold')))->toBe(['OFF']);
});

it('appends staged reference images as fileData parts after the merged prompt', function () {
    $request = VertexBatchRequestBuilder::geminiImage(
        systemPrompt: 'System',
        userPrompt: 'Scene',
        aspectRatio: '16:9',
        referenceFileData: [
            ['fileUri' => 'gs://bucket/ref.png', 'mimeType' => 'image/png'],
        ],
    );

    expect($request['contents'][0]['parts'])->toHaveCount(2)
        ->and($request['contents'][0]['parts'][1]['fileData'])->toBe([
            'fileUri' => 'gs://bucket/ref.png',
            'mimeType' => 'image/png',
        ]);
});

it('builds gemini text batch requests with optional reference fileData', function () {
    $request = VertexBatchRequestBuilder::geminiText(
        systemPrompt: 'Answer briefly.',
        userPrompt: 'What color dominates this image?',
        referenceFileData: [
            ['fileUri' => 'gs://bucket/ref.png', 'mimeType' => 'image/png'],
        ],
        maxOutputTokens: 16,
        temperature: 0.0,
    );

    expect($request['systemInstruction']['parts'][0]['text'])->toBe('Answer briefly.')
        ->and($request['contents'][0]['parts'])->toHaveCount(2)
        ->and($request['contents'][0]['parts'][1]['fileData']['fileUri'])->toBe('gs://bucket/ref.png')
        ->and($request['generationConfig']['maxOutputTokens'])->toBe(16);
});

it('exposes model-specific aspect ratios from config', function () {
    $registry = AiModelRegistry::fromDefaults();

    expect($registry->aspectRatios('image', 'vertex-imagen-3'))->toBe(['16:9', '9:16', '1:1', '4:3', '3:4'])
        ->and($registry->aspectRatios('image', 'vertex-gemini-3.1-flash-image'))->toContain('21:9')
        ->and($registry->aspectRatios('video', 'veo-3.1-fast-vertex'))->toBe(['16:9', '9:16'])
        ->and($registry->durationSeconds('veo-3.1-fast-vertex'))->toBe([4, 6, 8]);
});

it('rejects unsupported aspect ratios at submit time', function () {
    $registry = AiModelRegistry::fromDefaults();

    expect(fn () => $registry->assertAspectRatioSupported('image', 'vertex-imagen-3', '21:9'))
        ->toThrow(InvalidArgumentException::class);
});

it('submits batch jobs through gcs and the gateway', function () {
    $config = makeTestVertexConfig();
    $gcs = new InMemoryGcsObjectStore('test-batch-bucket');
    $gateway = new FakeBatchJobGateway();
    $service = new VertexBatchService($config, $gcs, $gateway);

    $result = $service->submitBatchJob(
        jsonlContent: '{"key":"item-1","request":{"contents":[]}}'."\n",
        modelResource: 'publishers/google/models/gemini-2.5-flash-001',
        displayName: 'outline-batch',
    );

    expect($result['vertex_job_name'])->toContain('batchPredictionJobs/')
        ->and($result['input_gcs_uri'])->toStartWith('gs://test-batch-bucket/batch-input/')
        ->and($result['output_gcs_uri_prefix'])->toStartWith('gs://test-batch-bucket/batch-output/');
});

it('fetches vertex batch job status', function () {
    $config = makeTestVertexConfig();
    $gcs = new InMemoryGcsObjectStore('test-batch-bucket');
    $gateway = new FakeBatchJobGateway();
    $jobName = 'projects/demo-project/locations/us-central1/batchPredictionJobs/1';
    $gateway->setStatus($jobName, [
        'name' => $jobName,
        'state' => 'JOB_STATE_SUCCEEDED',
        'completionStats' => ['successfulCount' => 2, 'failedCount' => 0],
    ]);

    $service = new VertexBatchService($config, $gcs, $gateway);
    $status = $service->getStatus($jobName);

    expect($status['state'])->toBe('JOB_STATE_SUCCEEDED')
        ->and($status['completionStats']['successfulCount'])->toBe(2);
});

it('downloads the output jsonl from gcs', function () {
    $config = makeTestVertexConfig();
    $gcs = new InMemoryGcsObjectStore('test-batch-bucket');
    $gcs->put('test-batch-bucket', 'batch-output/job-1/predictions.jsonl', '{"key":"item-1"}');
    $gateway = new FakeBatchJobGateway();
    $service = new VertexBatchService($config, $gcs, $gateway);

    $content = $service->downloadOutputJsonl('gs://test-batch-bucket/batch-output/job-1/');

    expect($content)->toContain('"key":"item-1"');
});

it('loads package defaults config', function () {
    expect(PackageConfig::defaults())->toHaveKey('vertex')
        ->and(PackageConfig::defaults()['text']['default_model'])->toBe('vertex-gemini-3.1-pro');
});
