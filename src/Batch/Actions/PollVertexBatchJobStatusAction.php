<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Batch\Actions;

use Kozmonos\VertexAi\Vertex\VertexBatchService;

class PollVertexBatchJobStatusAction
{
    public function __construct(
        private readonly VertexBatchService $batchService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function execute(string $vertexJobName): array
    {
        return $this->batchService->getStatus($vertexJobName);
    }
}
