<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Batch\Actions;

use Kozmonos\VertexAi\Batch\Data\BatchRequestLine;
use Kozmonos\VertexAi\Batch\Data\VertexBatchSubmission;
use Kozmonos\VertexAi\Batch\Support\VertexBatchJsonl;
use Kozmonos\VertexAi\Vertex\VertexBatchService;

final class SubmitVertexBatchJobAction
{
    public function __construct(
        private readonly VertexBatchService $batchService,
    ) {}

    /**
     * @param  list<BatchRequestLine|array{key: string, request: array<string, mixed>}>  $lines
     */
    public function execute(array $lines, string $modelResource, ?string $displayName = null): VertexBatchSubmission
    {
        $submission = $this->batchService->submitBatchJob(
            jsonlContent: VertexBatchJsonl::encode($lines),
            modelResource: $modelResource,
            displayName: $displayName,
        );

        return VertexBatchSubmission::fromArray($submission);
    }
}
