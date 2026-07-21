<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Vertex;

use Kozmonos\VertexAi\Contracts\BatchJobGatewayInterface;
use Kozmonos\VertexAi\Contracts\BatchJobProvider;
use Kozmonos\VertexAi\Contracts\GcsObjectStoreInterface;
use Kozmonos\VertexAi\Exceptions\AiProviderException;
use Kozmonos\VertexAi\Exceptions\VertexException;
use Kozmonos\VertexAi\Support\Uuid;

final class VertexBatchService implements BatchJobProvider
{
    public function __construct(
        private readonly VertexConfig $config,
        private readonly GcsObjectStoreInterface $gcs,
        private readonly BatchJobGatewayInterface $batchGateway,
    ) {}

    /**
     * @return array{
     *     vertex_job_name: string,
     *     input_gcs_uri: string,
     *     output_gcs_uri_prefix: string,
     * }
     */
    public function submitBatchJob(string $jsonlContent, string $modelResource, ?string $displayName = null): array
    {
        $this->config->assertBatchReady();
        $bucket = $this->config->batch->gcsBucket;

        $objectName = 'batch-input/'.Uuid::v4().'.jsonl';
        $inputUri = $this->gcs->upload($objectName, $jsonlContent, 'application/jsonl');
        $outputPrefix = "gs://{$bucket}/batch-output/".Uuid::v4().'/';

        $submission = $this->batchGateway->createJob($inputUri, $outputPrefix, $modelResource, $displayName);

        return [
            'vertex_job_name' => $submission->vertexJobName,
            'input_gcs_uri' => $submission->inputGcsUri,
            'output_gcs_uri_prefix' => $submission->outputGcsUriPrefix,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getStatus(string $externalJobId): array
    {
        return $this->batchGateway->getStatus($externalJobId);
    }

    /**
     * @return array<string, mixed>
     *
     * @deprecated Use getStatus()
     */
    public function getJobStatus(string $vertexJobName): array
    {
        return $this->getStatus($vertexJobName);
    }

    public function cancel(string $externalJobId): void
    {
        try {
            $this->batchGateway->cancel($externalJobId);
        } catch (VertexException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new VertexException(message: $exception->getMessage(), statusCode: 0, previous: $exception);
        }
    }

    public function downloadOutputJsonl(string $outputGcsUriPrefix): string
    {
        $parsed = $this->parseGcsUri(rtrim($outputGcsUriPrefix, '/'));
        $bucket = $parsed['bucket'];
        $objectPrefix = rtrim($parsed['object'], '/').'/';
        $directObject = $objectPrefix.'predictions.jsonl';

        try {
            return rtrim($this->gcs->download($bucket, $directObject))."\n";
        } catch (AiProviderException) {
            // fall through
        }

        $predictionObjects = $this->findPredictionJsonlObjects($bucket, $objectPrefix);

        if ($predictionObjects === []) {
            throw new AiProviderException(
                "Failed to download Vertex batch output JSONL: no predictions.jsonl under [{$outputGcsUriPrefix}].",
            );
        }

        $chunks = [];

        foreach ($predictionObjects as $objectName) {
            $chunks[] = rtrim($this->gcs->download($bucket, $objectName));
        }

        return implode("\n", array_filter($chunks, fn (string $chunk): bool => $chunk !== ''))."\n";
    }

    public function uploadBinary(string $objectName, string $binaryContent, string $contentType): string
    {
        $this->config->assertBatchReady();

        return $this->gcs->upload($objectName, $binaryContent, $contentType);
    }

    /**
     * @return list<string>
     */
    private function findPredictionJsonlObjects(string $bucket, string $objectPrefix): array
    {
        $objectNames = $this->gcs->listByPrefix($bucket, $objectPrefix);

        $predictionFiles = array_values(array_filter(
            $objectNames,
            fn (string $name): bool => str_ends_with($name, 'predictions.jsonl'),
        ));

        if ($predictionFiles !== []) {
            return $predictionFiles;
        }

        return array_values(array_filter(
            $objectNames,
            fn (string $name): bool => str_ends_with($name, '.jsonl'),
        ));
    }

    /**
     * @return array{bucket: string, object: string}
     */
    private function parseGcsUri(string $uri): array
    {
        if (! str_starts_with($uri, 'gs://')) {
            throw new AiProviderException("Invalid GCS URI [{$uri}].");
        }

        $path = substr($uri, 5);
        $slashPosition = strpos($path, '/');

        if ($slashPosition === false) {
            throw new AiProviderException("Invalid GCS URI [{$uri}].");
        }

        return [
            'bucket' => substr($path, 0, $slashPosition),
            'object' => substr($path, $slashPosition + 1),
        ];
    }
}
