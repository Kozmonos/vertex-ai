<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Enums;

enum AiBatchDispatchMode: string
{
    case OnDemand = 'on_demand';
    case VertexBatch = 'vertex_batch';
    case QueueBatch = 'queue_batch';
}
