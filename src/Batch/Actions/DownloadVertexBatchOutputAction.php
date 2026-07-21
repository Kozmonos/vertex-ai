<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Batch\Actions;

use Kozmonos\VertexAi\Vertex\VertexBatchService;

final class DownloadVertexBatchOutputAction
{
    public function __construct(
        private readonly VertexBatchService $batchService,
    ) {}

    public function execute(string $outputGcsUriPrefix): string
    {
        return $this->batchService->downloadOutputJsonl($outputGcsUriPrefix);
    }
}
