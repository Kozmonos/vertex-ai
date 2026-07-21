<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

$outputDir = integrationPackageRoot().'/tests/fixtures/output';
if (! is_dir($outputDir)) {
    mkdir($outputDir, 0755, true);
}

$referencePath = liveFixturePath('red-square.png');
copy($referencePath, $outputDir.'/00-reference-red-square.png');

echo "Saved reference: {$outputDir}/00-reference-red-square.png".PHP_EOL;

try {
    $result = liveImageProvider()->generateImage(
        prompt: liveImageGenerationPrompt(),
        modelId: liveImageModelKey(),
        aspectRatio: '1:1',
        options: [
            'reference_image_urls' => [liveFixtureDataUri('red-square.png')],
        ],
    );
} catch (Throwable $exception) {
    echo 'On-demand generation failed: '.$exception->getMessage().PHP_EOL;
    exit(1);
}

$onDemandPath = $outputDir.'/01-on-demand-blue-square.png';
file_put_contents($onDemandPath, base64_decode((string) $result->imageBase64, true));
echo 'Saved on-demand: '.$onDemandPath.' ('.filesize($onDemandPath).' bytes)'.PHP_EOL;

$service = liveBatchImageService();
$config = liveImageVertexConfig();
$bucket = $config->batch->gcsBucket;
$gcs = new Kozmonos\VertexAi\Infrastructure\Gcs\GoogleCloudGcsObjectStore($config);

$objects = $gcs->listByPrefix($bucket, 'batch-output/');
$predictionFiles = array_values(array_filter(
    $objects,
    static fn (string $name): bool => str_ends_with($name, 'predictions.jsonl'),
));

if ($predictionFiles === []) {
    echo 'No batch predictions.jsonl found in GCS — skipping batch download.'.PHP_EOL;
    exit(0);
}

rsort($predictionFiles);
$latestPrediction = $predictionFiles[0];
$jsonl = $gcs->download($bucket, $latestPrediction);
$batchPath = $outputDir.'/02-batch-blue-square.png';

if (saveFirstInlineImageFromBatchJsonl($jsonl, $batchPath)) {
    echo 'Saved batch (from '.$latestPrediction.'): '.$batchPath.' ('.filesize($batchPath).' bytes)'.PHP_EOL;
} else {
    echo 'Latest batch JSONL had no inline image: '.$latestPrediction.PHP_EOL;
}

function saveFirstInlineImageFromBatchJsonl(string $jsonl, string $targetPath): bool
{
    foreach (explode("\n", trim($jsonl)) as $line) {
        if (trim($line) === '') {
            continue;
        }

        $payload = json_decode($line, true);

        if (! is_array($payload)) {
            continue;
        }

        $base64 = extractInlineImageBase64($payload);

        if ($base64 !== null) {
            file_put_contents($targetPath, base64_decode($base64, true));

            return true;
        }
    }

    return false;
}

/**
 * @param  array<string, mixed>  $payload
 */
function extractInlineImageBase64(array $payload): ?string
{
    $response = $payload['response'] ?? null;

    if (! is_array($response)) {
        return null;
    }

    $candidates = $response['candidates'] ?? null;

    if (! is_array($candidates) || ! isset($candidates[0]) || ! is_array($candidates[0])) {
        return null;
    }

    $parts = $candidates[0]['content']['parts'] ?? null;

    if (! is_array($parts)) {
        return null;
    }

    foreach ($parts as $part) {
        if (! is_array($part)) {
            continue;
        }

        $data = $part['inlineData']['data'] ?? null;

        if (is_string($data) && $data !== '') {
            return $data;
        }
    }

    return null;
}
