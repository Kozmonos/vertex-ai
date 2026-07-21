<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Batch\Actions;

use Kozmonos\VertexAi\Contracts\BatchJobProvider;

final class CancelVertexBatchJobGatewayAction
{
    public function __construct(
        private readonly BatchJobProvider $batchJobProvider,
    ) {}

    public function execute(string $externalJobId): void
    {
        $this->batchJobProvider->cancel($externalJobId);
    }
}
