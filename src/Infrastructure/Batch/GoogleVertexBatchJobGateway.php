<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Infrastructure\Batch;

use Google\Cloud\AIPlatform\V1\BatchPredictionJob;
use Google\Cloud\AIPlatform\V1\CancelBatchPredictionJobRequest;
use Google\Cloud\AIPlatform\V1\CreateBatchPredictionJobRequest;
use Google\Cloud\AIPlatform\V1\GetBatchPredictionJobRequest;
use Google\Cloud\AIPlatform\V1\BatchPredictionJob\InputConfig;
use Google\Cloud\AIPlatform\V1\BatchPredictionJob\OutputConfig;
use Google\Cloud\AIPlatform\V1\Client\JobServiceClient;
use Google\Cloud\AIPlatform\V1\GcsDestination;
use Google\Cloud\AIPlatform\V1\GcsSource;
use Kozmonos\VertexAi\Batch\Data\VertexBatchSubmission;
use Kozmonos\VertexAi\Contracts\BatchJobGatewayInterface;
use Kozmonos\VertexAi\Vertex\VertexConfig;

final class GoogleVertexBatchJobGateway implements BatchJobGatewayInterface
{
    private ?JobServiceClient $client = null;

    public function __construct(
        private readonly VertexConfig $config,
    ) {}

    public function createJob(string $inputUri, string $outputPrefix, string $modelResource, ?string $displayName): VertexBatchSubmission
    {
        $parent = $this->client()->locationName($this->config->projectId, $this->config->location);

        $job = (new BatchPredictionJob)
            ->setDisplayName($displayName ?? 'vertex-batch-'.date('Ymd-His'))
            ->setModel($this->normalizeModelResource($modelResource))
            ->setInputConfig(
                (new InputConfig)
                    ->setInstancesFormat('jsonl')
                    ->setGcsSource((new GcsSource)->setUris([$inputUri])),
            )
            ->setOutputConfig(
                (new OutputConfig)
                    ->setPredictionsFormat('jsonl')
                    ->setGcsDestination((new GcsDestination)->setOutputUriPrefix($outputPrefix)),
            );

        $response = $this->client()->createBatchPredictionJob(
            CreateBatchPredictionJobRequest::build($parent, $job),
        );

        return new VertexBatchSubmission(
            vertexJobName: $response->getName(),
            inputGcsUri: $inputUri,
            outputGcsUriPrefix: $outputPrefix,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function getStatus(string $jobName): array
    {
        $job = $this->client()->getBatchPredictionJob(
            GetBatchPredictionJobRequest::build($jobName),
        );

        $decoded = json_decode($job->serializeToJsonString(), true);

        if (! is_array($decoded)) {
            return [];
        }

        /** @var array<string, mixed> $status */
        $status = $decoded;

        return $status;
    }

    public function cancel(string $jobName): void
    {
        $this->client()->cancelBatchPredictionJob(
            CancelBatchPredictionJobRequest::build($jobName),
        );
    }

    private function client(): JobServiceClient
    {
        if ($this->client !== null) {
            return $this->client;
        }

        $this->config->assertReady();

        $this->client = new JobServiceClient([
            'credentials' => $this->config->credentialsPath,
            'apiEndpoint' => $this->apiEndpoint(),
        ]);

        return $this->client;
    }

    private function apiEndpoint(): string
    {
        $endpoint = $this->config->resolvedApiEndpoint();

        return str_replace('https://', '', rtrim($endpoint, '/'));
    }

    private function normalizeModelResource(string $modelResource): string
    {
        if (str_starts_with($modelResource, 'projects/')) {
            return $modelResource;
        }

        return sprintf(
            'projects/%s/locations/%s/%s',
            $this->config->projectId,
            $this->config->location,
            ltrim($modelResource, '/'),
        );
    }
}
