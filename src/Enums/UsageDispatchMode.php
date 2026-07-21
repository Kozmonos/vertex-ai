<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Enums;

enum UsageDispatchMode: string
{
    case OnDemand = 'on_demand';
    case Batch = 'batch';

    public function label(): string
    {
        return match ($this) {
            self::OnDemand => 'On-demand',
            self::Batch => 'Batch',
        };
    }
}
