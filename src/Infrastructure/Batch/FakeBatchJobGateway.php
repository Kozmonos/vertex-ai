<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Infrastructure\Batch;

use Kozmonos\VertexAi\Batch\Data\VertexBatchSubmission;
use Kozmonos\VertexAi\Contracts\BatchJobGatewayInterface;
use Kozmonos\VertexAi\Exceptions\VertexException;

final class FakeBatchJobGateway implements BatchJobGatewayInterface
{
    /** @var array<string, array<string, mixed>> */
    private array $statuses = [];

    private int $counter = 0;

    public function createJob(string $inputUri, string $outputPrefix, string $modelResource, ?string $displayName): VertexBatchSubmission
    {
        $this->counter++;
        $jobName = "projects/demo-project/locations/us-central1/batchPredictionJobs/{$this->counter}";

        $this->statuses[$jobName] = [
            'name' => $jobName,
            'state' => 'JOB_STATE_PENDING',
        ];

        return new VertexBatchSubmission(
            vertexJobName: $jobName,
            inputGcsUri: $inputUri,
            outputGcsUriPrefix: $outputPrefix,
        );
    }

    /**
     * @param  array<string, mixed>  $status
     */
    public function setStatus(string $jobName, array $status): void
    {
        $this->statuses[$jobName] = $status;
    }

    /**
     * @return array<string, mixed>
     */
    public function getStatus(string $jobName): array
    {
        return $this->statuses[$jobName] ?? ['name' => $jobName, 'state' => 'JOB_STATE_SUCCEEDED'];
    }

    public function cancel(string $jobName): void
    {
        if (isset($this->statuses[$jobName]['error'])) {
            $error = $this->statuses[$jobName]['error'];
            throw new VertexException(
                message: is_string($error) ? $error : 'Batch job cancel failed.',
                statusCode: 400,
            );
        }
    }
}
