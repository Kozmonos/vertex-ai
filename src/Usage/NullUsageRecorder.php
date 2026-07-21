<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Usage;

use Kozmonos\VertexAi\Contracts\UsageRecorder;

final class NullUsageRecorder implements UsageRecorder
{
    public function record(UsageRecord $record): void {}
}
