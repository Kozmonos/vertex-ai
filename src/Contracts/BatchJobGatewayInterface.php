<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Contracts;

use Kozmonos\VertexAi\Batch\Data\VertexBatchSubmission;

interface BatchJobGatewayInterface
{
    public function createJob(
        string $inputUri,
        string $outputPrefix,
        string $modelResource,
        ?string $displayName,
    ): VertexBatchSubmission;

    /**
     * @return array<string, mixed>
     */
    public function getStatus(string $jobName): array;

    public function cancel(string $jobName): void;
}
