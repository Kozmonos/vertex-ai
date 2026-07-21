<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

use Kozmonos\VertexAi\Infrastructure\Auth\GoogleAuthTokenProvider;
use Kozmonos\VertexAi\Infrastructure\Http\VertexHttpTransport;
use Kozmonos\VertexAi\Support\AiModelRegistry;
use Kozmonos\VertexAi\Vertex\VertexConfig;

$locations = ['global', 'us-central1', 'europe-west4'];
$models = [
    'gemini-3.1-flash-image',
    'gemini-3.1-flash-image-preview',
    'imagen-3.0-generate-001',
    'imagen-3.0-fast-generate-001',
];

$fixture = liveFixtureDataUri('red-square.png');
$prompt = 'Solid blue square on white background. Flat minimal style like the reference.';

echo 'Project: '.integrationEnvString('VERTEX_PROJECT_ID').PHP_EOL.PHP_EOL;

foreach ($locations as $location) {
    $config = livePackageConfig();
    $config['vertex']['location'] = $location;
    $vertexConfig = VertexConfig::fromArray($config, integrationPackageRoot());
    $transport = new VertexHttpTransport(
        $vertexConfig,
        new GoogleAuthTokenProvider($vertexConfig),
    );

    echo "=== location: {$location} ===".PHP_EOL;

    foreach ($models as $modelId) {
        $isImagen = str_starts_with($modelId, 'imagen-');

        try {
            if ($isImagen) {
                $response = $transport->predict("publishers/google/models/{$modelId}", [
                    'instances' => [['prompt' => $prompt]],
                    'parameters' => ['aspectRatio' => '1:1', 'sampleCount' => 1],
                ]);
                $hasImage = str_contains(json_encode($response), 'bytesBase64Encoded');
            } else {
                $response = $transport->generateContent("publishers/google/models/{$modelId}", [
                    'contents' => [[
                        'role' => 'user',
                        'parts' => [
                            ['text' => $prompt],
                            ['inlineData' => [
                                'mimeType' => 'image/png',
                                'data' => explode(',', $fixture, 2)[1],
                            ]],
                        ],
                    ]],
                    'generationConfig' => [
                        'responseModalities' => ['TEXT', 'IMAGE'],
                        'imageConfig' => ['aspectRatio' => '1:1', 'imageSize' => '1K'],
                    ],
                ]);
                $hasImage = str_contains(json_encode($response), 'inlineData');
            }

            echo '  OK  '.$modelId.' image='.($hasImage ? 'yes' : 'no').PHP_EOL;
        } catch (Throwable $exception) {
            $message = preg_replace('/\s+/', ' ', $exception->getMessage()) ?? $exception->getMessage();
            echo '  FAIL '.$modelId.' '.substr($message, 0, 140).PHP_EOL;
        }
    }

    echo PHP_EOL;
}
