<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Contracts;

use Kozmonos\VertexAi\Usage\UsageRecord;

interface UsageRecorder
{
    public function record(UsageRecord $record): void;
}
