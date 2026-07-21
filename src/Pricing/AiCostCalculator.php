<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Pricing;

use Kozmonos\VertexAi\Enums\PricingStatus;
use Kozmonos\VertexAi\Enums\UsageDispatchMode;
use Kozmonos\VertexAi\Usage\UsageMetrics;

final class AiCostCalculator
{
    public function __construct(
        private readonly AiPricingCatalog $catalog,
    ) {}

    public function calculate(
        string $modelId,
        UsageMetrics $usage,
        UsageDispatchMode $dispatchMode,
    ): CostCalculationResult {
        if (! $this->catalog->isPriced($modelId)) {
            return new CostCalculationResult(
                costUsd: null,
                status: PricingStatus::Unpriced,
                batchDiscountApplied: false,
            );
        }

        if (! $usage->hasBillableUnits()) {
            return new CostCalculationResult(
                costUsd: null,
                status: PricingStatus::MissingUsage,
                batchDiscountApplied: false,
            );
        }

        $rates = $this->catalog->standardRates($modelId);
        $billing = $this->catalog->billing($modelId);

        if ($rates === null || $billing === null) {
            return new CostCalculationResult(null, PricingStatus::Unpriced, false);
        }

        $cost = match ($billing) {
            'tokens' => $this->tokenCost($rates, $usage),
            'per_image' => $this->perImageCost($rates, $usage),
            'per_second' => $this->perSecondCost($rates, $usage),
            default => null,
        };

        if ($cost === null) {
            return new CostCalculationResult(null, PricingStatus::MissingUsage, false);
        }

        $batchDiscount = $dispatchMode === UsageDispatchMode::Batch
            && $this->catalog->supportsBatch($modelId);

        if ($batchDiscount) {
            $cost *= $this->catalog->batchDiscount();
        }

        return new CostCalculationResult(
            costUsd: round($cost, 6),
            status: PricingStatus::Priced,
            batchDiscountApplied: $batchDiscount,
        );
    }

    /**
     * @param  array<string, mixed>  $rates
     */
    private function tokenCost(array $rates, UsageMetrics $usage): ?float
    {
        $input = $usage->inputTokens ?? 0;
        $textOutput = $usage->outputTokens ?? 0;
        $imageOutput = $usage->imageOutputTokens;

        if ($imageOutput === null && ($usage->imageCount ?? 0) > 0) {
            $defaultImageTokens = is_numeric($rates['default_image_output_tokens'] ?? null)
                ? (int) $rates['default_image_output_tokens']
                : 1120;
            $imageOutput = $defaultImageTokens * (int) $usage->imageCount;
        }

        $imageOutput ??= 0;

        if ($input === 0 && $textOutput === 0 && $imageOutput === 0) {
            return null;
        }

        $threshold = is_numeric($rates['long_context_threshold'] ?? null)
            ? (int) $rates['long_context_threshold']
            : null;
        $longContext = $threshold !== null && $input > $threshold;

        $inputRate = $longContext && is_numeric($rates['input_per_1m_over_200k'] ?? null)
            ? (float) $rates['input_per_1m_over_200k']
            : (is_numeric($rates['input_per_1m'] ?? null) ? (float) $rates['input_per_1m'] : 0.0);

        $outputRate = $longContext && is_numeric($rates['output_per_1m_over_200k'] ?? null)
            ? (float) $rates['output_per_1m_over_200k']
            : (is_numeric($rates['output_per_1m'] ?? null) ? (float) $rates['output_per_1m'] : 0.0);

        $imageOutputRate = is_numeric($rates['image_output_per_1m'] ?? null)
            ? (float) $rates['image_output_per_1m']
            : $outputRate;

        return ($input / 1_000_000) * $inputRate
            + ($textOutput / 1_000_000) * $outputRate
            + ($imageOutput / 1_000_000) * $imageOutputRate;
    }

    /**
     * @param  array<string, mixed>  $rates
     */
    private function perImageCost(array $rates, UsageMetrics $usage): ?float
    {
        $count = $usage->imageCount ?? 0;

        if ($count <= 0 || ! is_numeric($rates['per_image'] ?? null)) {
            return null;
        }

        return $count * (float) $rates['per_image'];
    }

    /**
     * @param  array<string, mixed>  $rates
     */
    private function perSecondCost(array $rates, UsageMetrics $usage): ?float
    {
        $seconds = $usage->durationSeconds ?? 0.0;

        if ($seconds <= 0) {
            return null;
        }

        $rate = $this->perSecondRate($rates, $usage->withAudio);

        if ($rate === null) {
            return null;
        }

        return $seconds * $rate;
    }

    /**
     * @param  array<string, mixed>  $rates
     */
    private function perSecondRate(array $rates, ?bool $withAudio): ?float
    {
        if ($withAudio === true && is_numeric($rates['per_second_with_audio'] ?? null)) {
            return (float) $rates['per_second_with_audio'];
        }

        if ($withAudio !== true && is_numeric($rates['per_second_without_audio'] ?? null)) {
            return (float) $rates['per_second_without_audio'];
        }

        if (is_numeric($rates['per_second'] ?? null)) {
            return (float) $rates['per_second'];
        }

        return null;
    }
}
