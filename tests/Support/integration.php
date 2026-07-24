<?php

declare(strict_types=1);

use Kozmonos\VertexAi\Batch\Support\VertexBatchJobState;
use Kozmonos\VertexAi\Batch\Support\VertexBatchRequestBuilder;
use Kozmonos\VertexAi\Batch\Support\VertexBatchModelResource;
use Kozmonos\VertexAi\Data\TextGenerationConfig;
use Kozmonos\VertexAi\Deepgram\DeepgramSttProvider;
use Kozmonos\VertexAi\Google\GoogleCloudTtsProvider;
use Kozmonos\VertexAi\Infrastructure\Auth\GoogleAuthTokenProvider;
use Kozmonos\VertexAi\Infrastructure\Batch\GoogleVertexBatchJobGateway;
use Kozmonos\VertexAi\Infrastructure\Gcs\GoogleCloudGcsObjectStore;
use Kozmonos\VertexAi\Infrastructure\Http\VertexHttpTransport;
use Kozmonos\VertexAi\Support\AiModelRegistry;
use Kozmonos\VertexAi\Support\ArrayTtsVoiceCatalog;
use Kozmonos\VertexAi\Support\ConfigValue;
use Kozmonos\VertexAi\Support\HttpReferenceImageLoader;
use Kozmonos\VertexAi\Vertex\VertexBatchService;
use Kozmonos\VertexAi\Vertex\VertexConfig;
use Kozmonos\VertexAi\Vertex\VertexImageProvider;
use Kozmonos\VertexAi\Exceptions\VertexException;
use Kozmonos\VertexAi\Vertex\VertexGeminiTtsProvider;
use Kozmonos\VertexAi\Vertex\VertexTextProvider;
use Kozmonos\VertexAi\Vertex\VertexVideoProvider;

function integrationPackageRoot(): string
{
    return dirname(__DIR__, 2);
}

function integrationEnvPath(): string
{
    return integrationPackageRoot().'/.env.integration';
}

function integrationEnvIsConfigured(): bool
{
    $path = integrationEnvPath();

    if (! is_file($path)) {
        return false;
    }

    loadIntegrationEnv();

    $credentialsPath = integrationEnvString('VERTEX_CREDENTIALS_PATH');

    return integrationEnvString('VERTEX_PROJECT_ID') !== ''
        && $credentialsPath !== ''
        && is_readable(integrationPackageRoot().'/'.$credentialsPath);
}

function loadIntegrationEnv(): void
{
    static $loaded = false;

    if ($loaded) {
        return;
    }

    $path = integrationEnvPath();

    if (! is_file($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES);

    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        if (! str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        $value = trim($value, "\"'");

        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
        putenv("{$key}={$value}");
    }

    $loaded = true;
}

function integrationEnvString(string $key, string $default = ''): string
{
    loadIntegrationEnv();

    $value = $_ENV[$key] ?? getenv($key);

    if (! is_string($value)) {
        return $default;
    }

    $value = trim($value);

    return $value !== '' ? $value : $default;
}

function integrationEnvBool(string $key, bool $default = false): bool
{
    $value = strtolower(integrationEnvString($key, $default ? 'true' : 'false'));

    return in_array($value, ['1', 'true', 'yes', 'on'], true);
}

/**
 * @return array<string, mixed>
 */
function livePackageConfig(): array
{
    /** @var array<string, mixed> $config */
    $config = require integrationPackageRoot().'/config/vertex-ai.php';

    $credentialsPath = integrationEnvString('VERTEX_CREDENTIALS_PATH');
    $googleCredentialsPath = integrationEnvString('GOOGLE_CREDENTIALS_PATH', $credentialsPath);

    $config['vertex'] = array_replace_recursive(
        is_array($config['vertex'] ?? null) ? $config['vertex'] : [],
        [
            'project_id' => integrationEnvString('VERTEX_PROJECT_ID'),
            'location' => integrationEnvString('VERTEX_LOCATION', 'global'),
            'credentials_path' => $credentialsPath,
            'batch' => [
                'gcs_bucket' => integrationEnvString('VERTEX_BATCH_GCS_BUCKET'),
                'ensure_bucket' => integrationEnvBool('VERTEX_BATCH_GCS_ENSURE_BUCKET', false),
            ],
        ],
    );

    $config['google'] = array_replace_recursive(
        is_array($config['google'] ?? null) ? $config['google'] : [],
        ['credentials_path' => $googleCredentialsPath],
    );

    $config['deepgram'] = array_replace_recursive(
        is_array($config['deepgram'] ?? null) ? $config['deepgram'] : [],
        ['api_key' => integrationEnvString('DEEPGRAM_API_KEY')],
    );

    $allowedHosts = array_values(array_filter(array_map(
        static fn (string $host): string => trim($host),
        explode(',', integrationEnvString('AI_OUTBOUND_ALLOWED_HOSTS')),
    )));

    if ($allowedHosts !== []) {
        $config['outbound'] = ['allowed_hosts' => $allowedHosts];
    }

    return $config;
}

function liveVertexConfig(): VertexConfig
{
    return VertexConfig::fromArray(livePackageConfig(), integrationPackageRoot());
}

function liveModelRegistry(): AiModelRegistry
{
    return new AiModelRegistry(livePackageConfig());
}

function liveTextProvider(): VertexTextProvider
{
    $config = liveVertexConfig();

    return new VertexTextProvider(
        new VertexHttpTransport($config, new GoogleAuthTokenProvider($config)),
        liveModelRegistry(),
    );
}

function liveImageVertexConfig(): VertexConfig
{
    $config = livePackageConfig();
    $imageLocation = integrationEnvString('VERTEX_IMAGE_LOCATION', integrationEnvString('VERTEX_LOCATION', 'global'));
    $config['vertex']['location'] = $imageLocation;

    return VertexConfig::fromArray($config, integrationPackageRoot());
}

function liveImageProvider(): VertexImageProvider
{
    $config = liveImageVertexConfig();

    return new VertexImageProvider(
        new VertexHttpTransport($config, new GoogleAuthTokenProvider($config)),
        liveModelRegistry(),
        new HttpReferenceImageLoader([]),
    );
}

function liveFixtureDataUri(string $relativePath): string
{
    $bytes = file_get_contents(liveFixturePath($relativePath));

    if ($bytes === false) {
        throw new RuntimeException('Fixture not readable: '.liveFixturePath($relativePath));
    }

    $extension = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
    $mimeType = match ($extension) {
        'jpg', 'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        default => 'image/png',
    };

    return 'data:'.$mimeType.';base64,'.base64_encode($bytes);
}

function liveImageModelKey(): string
{
    return integrationEnvString('INTEGRATION_IMAGE_MODEL', 'vertex-gemini-3.1-flash-image');
}

function skipIfImageGenerationUnavailable(VertexException $exception): void
{
    $message = $exception->getMessage();

    if (
        str_contains($message, 'was not found')
        || str_contains($message, 'does not have access')
        || str_contains($message, 'Multi-modal output is not supported')
        || str_contains($message, 'invalid argument')
    ) {
        test()->markTestSkipped(
            'Vertex image generation is not available for this project/model. '
            .'Enable Gemini image or Imagen on the GCP project, or set INTEGRATION_IMAGE_MODEL in .env.integration.',
        );
    }
}

function skipIfVideoGenerationUnavailable(VertexException $exception): void
{
    $message = $exception->getMessage();

    if (
        str_contains($message, 'was not found')
        || str_contains($message, 'does not have access')
        || str_contains($message, 'not enabled')
        || str_contains($message, 'invalid argument')
        || str_contains($message, 'Permission denied')
    ) {
        test()->markTestSkipped(
            'Vertex video generation is not available for this project/model/location. '
            .'Enable Veo on the GCP project or set INTEGRATION_VIDEO_MODEL / VERTEX_VIDEO_LOCATION in .env.integration.',
        );
    }
}

function liveImageGenerationPrompt(): string
{
    return 'Solid blue square on a white background. Flat minimal style like the reference.';
}

function liveFixturePath(string $relativePath): string
{
    return integrationPackageRoot().'/tests/fixtures/'.$relativePath;
}

function liveCheapTextConfig(): TextGenerationConfig
{
    return new TextGenerationConfig(
        maxOutputTokens: 16,
        thinkingBudget: 0,
        temperature: 0.0,
    );
}

function skipUnlessIntegrationEnvConfigured(): void
{
    if (! integrationEnvIsConfigured()) {
        test()->markTestSkipped(
            'Copy .env.integration.example to .env.integration and add storage/credentials/vertex-service-account.json.',
        );
    }
}

function integrationBatchIsConfigured(): bool
{
    loadIntegrationEnv();

    return integrationEnvString('VERTEX_BATCH_GCS_BUCKET') !== '';
}

function integrationDeepgramIsConfigured(): bool
{
    loadIntegrationEnv();

    return integrationEnvString('DEEPGRAM_API_KEY') !== '';
}

function skipUnlessBatchConfigured(): void
{
    skipUnlessIntegrationEnvConfigured();

    if (! integrationBatchIsConfigured()) {
        test()->markTestSkipped('Set VERTEX_BATCH_GCS_BUCKET in .env.integration for batch live tests.');
    }
}

function skipUnlessDeepgramConfigured(): void
{
    skipUnlessIntegrationEnvConfigured();

    if (! integrationDeepgramIsConfigured()) {
        test()->markTestSkipped('Set DEEPGRAM_API_KEY in .env.integration for STT live tests.');
    }
}

function liveGoogleTtsProvider(): GoogleCloudTtsProvider
{
    $config = livePackageConfig();
    /** @var array<string, mixed> $google */
    $google = is_array($config['google'] ?? null) ? $config['google'] : [];
    $vertexConfig = liveVertexConfig();

    return new GoogleCloudTtsProvider(
        tokenProvider: new GoogleAuthTokenProvider($vertexConfig),
        voices: new ArrayTtsVoiceCatalog([[
            'id' => 'en-US-Standard-A',
            'voice_id' => 'en-US-Standard-A',
            'language' => 'en-US',
            'speed' => 1.0,
        ]]),
        endpoint: ConfigValue::string($google['tts_api_endpoint'] ?? null, 'https://texttospeech.googleapis.com/v1/text:synthesize'),
        timeout: ConfigValue::int($google['http']['timeout'] ?? null, 120),
    );
}

function liveVertexGeminiTtsProvider(): VertexGeminiTtsProvider
{
    // Gemini 3.1 Flash TTS on Cloud Text-to-Speech API uses the global endpoint.
    // @see https://cloud.google.com/text-to-speech/docs/gemini-tts#available_regions
    $config = livePackageConfig();
    $config['vertex']['location'] = integrationEnvString('VERTEX_TTS_LOCATION', 'global');

    return new VertexGeminiTtsProvider(
        tokenProvider: new GoogleAuthTokenProvider(VertexConfig::fromArray($config, integrationPackageRoot())),
        voices: new ArrayTtsVoiceCatalog([[
            'id' => 'vertex-achernar',
            'provider' => 'vertex',
            'model' => 'gemini-3.1-flash-tts-preview',
            'voice_id' => 'Achernar',
            'language' => 'en',
            'locale' => 'en-US',
            'speed' => 1.0,
        ]]),
        config: VertexConfig::fromArray($config, integrationPackageRoot()),
    );
}

function liveVideoVertexConfig(): VertexConfig
{
    $config = livePackageConfig();
    // Veo predictLongRunning is documented for us-central1, not global.
    // @see https://cloud.google.com/vertex-ai/generative-ai/docs/video/generate-videos-from-text
    $videoLocation = integrationEnvString('VERTEX_VIDEO_LOCATION', 'us-central1');
    $config['vertex']['location'] = $videoLocation;

    return VertexConfig::fromArray($config, integrationPackageRoot());
}

function liveVideoProvider(): VertexVideoProvider
{
    $config = liveVideoVertexConfig();

    return new VertexVideoProvider(
        new VertexHttpTransport($config, new GoogleAuthTokenProvider($config)),
        liveModelRegistry(),
        new HttpReferenceImageLoader([]),
    );
}

function liveVideoModelKey(): string
{
    return integrationEnvString('INTEGRATION_VIDEO_MODEL', 'veo-3.1-fast-vertex');
}

function liveVideoStorageUriPrefix(): string
{
    $bucket = integrationEnvString('VERTEX_BATCH_GCS_BUCKET');

    if ($bucket === '') {
        throw new RuntimeException('VERTEX_BATCH_GCS_BUCKET is required for Veo output storage.');
    }

    $runId = bin2hex(random_bytes(8));

    return "gs://{$bucket}/veo-output/integration/{$runId}/";
}

function liveVideoGenerationPrompt(): string
{
    return 'A single red balloon floating against a clear blue sky. Minimal cinematic shot.';
}

function liveDeepgramSttProvider(): DeepgramSttProvider
{
    $config = livePackageConfig();
    /** @var array<string, mixed> $deepgram */
    $deepgram = is_array($config['deepgram'] ?? null) ? $config['deepgram'] : [];

    return new DeepgramSttProvider(
        apiKey: ConfigValue::string($deepgram['api_key'] ?? null),
        endpoint: ConfigValue::string($deepgram['api_endpoint'] ?? null, 'https://api.deepgram.com/v1/listen'),
        timeout: ConfigValue::int($deepgram['http']['timeout'] ?? null, 300),
    );
}

function liveBatchService(): VertexBatchService
{
    $config = liveVertexConfig();

    return new VertexBatchService(
        $config,
        new GoogleCloudGcsObjectStore($config),
        new GoogleVertexBatchJobGateway($config),
    );
}

function liveBatchImageService(): VertexBatchService
{
    $config = liveImageVertexConfig();

    return new VertexBatchService(
        $config,
        new GoogleCloudGcsObjectStore($config),
        new GoogleVertexBatchJobGateway($config),
    );
}

/**
 * @return array<string, mixed>
 */
function pollLiveBatchJob(VertexBatchService $service, string $jobName, int $timeoutSeconds = 900, int $sleepSeconds = 15): array
{
    $deadline = time() + $timeoutSeconds;

    while (time() < $deadline) {
        $status = $service->getStatus($jobName);
        $state = is_string($status['state'] ?? null) ? $status['state'] : null;

        if (VertexBatchJobState::isTerminal($state)) {
            return $status;
        }

        sleep($sleepSeconds);
    }

    throw new RuntimeException("Vertex batch job timed out after {$timeoutSeconds}s: {$jobName}");
}

function liveCheapBatchTextLine(string $key = 'live-1'): array
{
    return [
        'key' => $key,
        'request' => VertexBatchRequestBuilder::geminiText(
            systemPrompt: 'Reply with exactly one word. No punctuation.',
            userPrompt: 'Reply with exactly: ok',
            referenceFileData: [],
            maxOutputTokens: 8,
            temperature: 0.0,
        ),
    ];
}

/**
 * @return array{fileUri: string, mimeType: string}
 */
function liveStageFixtureForBatch(string $relativePath): array
{
    $fixturePath = liveFixturePath($relativePath);
    $bytes = file_get_contents($fixturePath);

    if ($bytes === false) {
        throw new RuntimeException("Fixture not readable: {$fixturePath}");
    }

    $extension = pathinfo($relativePath, PATHINFO_EXTENSION) ?: 'bin';
    $contentHash = substr(hash('sha256', $bytes), 0, 16);
    $objectName = "batch-refs/integration/{$contentHash}.{$extension}";
    $mimeType = match (strtolower($extension)) {
        'png' => 'image/png',
        'jpg', 'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        default => 'application/octet-stream',
    };

    $fileUri = liveBatchService()->uploadBinary($objectName, $bytes, $mimeType);

    return [
        'fileUri' => $fileUri,
        'mimeType' => $mimeType,
    ];
}

function liveCheapBatchVisionLine(string $key = 'live-vision-1'): array
{
    return [
        'key' => $key,
        'request' => VertexBatchRequestBuilder::geminiText(
            systemPrompt: 'Answer in exactly three English words. No punctuation.',
            userPrompt: 'What color dominates this image?',
            referenceFileData: [liveStageFixtureForBatch('red-square.png')],
            maxOutputTokens: 16,
            temperature: 0.0,
        ),
    ];
}

function liveBatchModelResource(): string
{
    return (new VertexBatchModelResource(liveModelRegistry()))
        ->forCapability('text', 'vertex-gemini-3.5-flash');
}

function liveBatchImageModelResource(): string
{
    return (new VertexBatchModelResource(liveModelRegistry()))
        ->forCapability('image', liveImageModelKey());
}

function liveCheapBatchImageLine(string $key = 'live-image-1'): array
{
    return [
        'key' => $key,
        'request' => VertexBatchRequestBuilder::geminiImage(
            systemPrompt: 'Generate one simple image only. No captions.',
            userPrompt: liveImageGenerationPrompt(),
            aspectRatio: '1:1',
            referenceFileData: [liveStageFixtureForBatch('red-square.png')],
        ),
    ];
}

function assertLiveBatchOutputContainsGeneratedImage(string $jsonl): void
{
    expect($jsonl)->toMatch('/"inlineData"\s*:\s*\{[^}]*"data"\s*:\s*"[A-Za-z0-9+\/_=-]{500,}/');
}
