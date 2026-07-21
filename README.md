# kozmonos/vertex-ai

[![CI](https://github.com/Kozmonos/vertex-ai/actions/workflows/ci.yml/badge.svg)](https://github.com/Kozmonos/vertex-ai/actions/workflows/ci.yml)

Framework-agnostic Vertex AI client for PHP: on-demand Gemini/Imagen/Veo, Google Cloud TTS, Deepgram STT, and Vertex batch prediction jobs (JSONL + GCS).

## Install

```bash
composer require kozmonos/vertex-ai
```

Published on [Packagist](https://packagist.org/packages/kozmonos/vertex-ai). Path repositories are only needed when developing the package locally alongside a consuming app.

## Configuration

Copy `config/vertex-ai.php` into your app or build `VertexConfig::fromArray()` manually:

```php
use Kozmonos\VertexAi\Vertex\VertexConfig;

$config = VertexConfig::fromArray(require 'vertex-ai.php', basePath: '/app');
```

Required for on-demand Vertex calls:

- `vertex.project_id`
- `vertex.credentials_path` (service account JSON)

Required for batch:

- `vertex.batch.gcs_bucket`

### Outbound reference images

HTTP/HTTPS reference image downloads are denied unless you configure an allowlist:

```php
'outbound' => [
    'allowed_hosts' => ['cdn.example.com'],
],
```

See [SECURITY.md](SECURITY.md) for the full hardening checklist.

## On-demand text

```php
use Kozmonos\VertexAi\Infrastructure\Auth\GoogleAuthTokenProvider;
use Kozmonos\VertexAi\Infrastructure\Http\VertexHttpTransport;
use Kozmonos\VertexAi\Support\AiModelRegistry;
use Kozmonos\VertexAi\Vertex\VertexTextProvider;

$registry = AiModelRegistry::fromDefaults();
$transport = new VertexHttpTransport($config, new GoogleAuthTokenProvider($config));
$text = new VertexTextProvider($transport, $registry);

$result = $text->generateText(
    systemPrompt: 'You are helpful.',
    userPrompt: 'Say hello.',
    modelId: 'vertex-gemini-3.1-pro',
);
```

## Batch submit

```php
use Kozmonos\VertexAi\Batch\Support\VertexBatchJsonl;
use Kozmonos\VertexAi\Infrastructure\Batch\FakeBatchJobGateway;
use Kozmonos\VertexAi\Infrastructure\Gcs\InMemoryGcsObjectStore;
use Kozmonos\VertexAi\Vertex\VertexBatchService;

$batch = new VertexBatchService($config, new InMemoryGcsObjectStore('my-bucket'), new FakeBatchJobGateway());

$submission = $batch->submitBatchJob(
    jsonlContent: VertexBatchJsonl::encode([['key' => 'line-1', 'request' => ['contents' => []]]]),
    modelResource: 'publishers/google/models/gemini-2.5-flash',
    displayName: 'my-batch',
);
```

Gemini image batch requests keep Vertex safety filters enabled by default. Pass `disableSafetyFilters: true` to `VertexBatchRequestBuilder::geminiImage()` only when you explicitly need them disabled.

## Usage recording

Wrap providers with `Kozmonos\VertexAi\Usage\Recording\*` and implement `Kozmonos\VertexAi\Contracts\UsageRecorder`, or use `NullUsageRecorder` in tests.

## Tests

```bash
composer install
composer test
composer analyse
```

## License

MIT. See [LICENSE](LICENSE).
