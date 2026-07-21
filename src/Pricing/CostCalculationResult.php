<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Pricing;

use Kozmonos\VertexAi\Enums\PricingStatus;

final readonly class CostCalculationResult
{
    public function __construct(
        public ?float $costUsd,
        public PricingStatus $status,
        public bool $batchDiscountApplied,
    ) {}
}
