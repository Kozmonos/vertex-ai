<?php

declare(strict_types=1);

use Kozmonos\VertexAi\Enums\PricingStatus;
use Kozmonos\VertexAi\Enums\UsageDispatchMode;
use Kozmonos\VertexAi\Pricing\AiCostCalculator;
use Kozmonos\VertexAi\Pricing\AiPricingCatalog;
use Kozmonos\VertexAi\Usage\UsageMetrics;

/**
 * @return array<string, mixed>
 */
function pricingConfig(): array
{
    return require __DIR__.'/../../../config/ai_pricing.php';
}

it('prices gemini 3.5 flash token usage at standard rates', function () {
    $calculator = new AiCostCalculator(new AiPricingCatalog(pricingConfig()));

    $result = $calculator->calculate(
        'gemini-3.5-flash',
        new UsageMetrics(inputTokens: 1_000_000, outputTokens: 1_000_000),
        UsageDispatchMode::OnDemand,
    );

    expect($result->status)->toBe(PricingStatus::Priced)
        ->and($result->costUsd)->toBe(10.5)
        ->and($result->batchDiscountApplied)->toBeFalse();
});

it('applies batch discount for batch-capable models', function () {
    $calculator = new AiCostCalculator(new AiPricingCatalog(pricingConfig()));

    $result = $calculator->calculate(
        'gemini-3.5-flash',
        new UsageMetrics(inputTokens: 1_000_000, outputTokens: 1_000_000),
        UsageDispatchMode::Batch,
    );

    expect($result->status)->toBe(PricingStatus::Priced)
        ->and($result->costUsd)->toBe(5.25)
        ->and($result->batchDiscountApplied)->toBeTrue();
});

it('uses long-context rates for gemini 3.1 pro over 200k input tokens', function () {
    $calculator = new AiCostCalculator(new AiPricingCatalog(pricingConfig()));

    $result = $calculator->calculate(
        'gemini-3.1-pro-preview',
        new UsageMetrics(inputTokens: 250_000, outputTokens: 1_000),
        UsageDispatchMode::OnDemand,
    );

    expect($result->status)->toBe(PricingStatus::Priced)
        ->and($result->costUsd)->toBe(1.018);
});

it('marks unpriced models without inventing a zero cost', function () {
    $calculator = new AiCostCalculator(new AiPricingCatalog(pricingConfig()));

    $result = $calculator->calculate(
        'google-cloud-tts',
        new UsageMetrics(inputTokens: 100, outputTokens: 100),
        UsageDispatchMode::OnDemand,
    );

    expect($result->status)->toBe(PricingStatus::Unpriced)
        ->and($result->costUsd)->toBeNull();
});

it('marks missing usage when metrics are empty', function () {
    $calculator = new AiCostCalculator(new AiPricingCatalog(pricingConfig()));

    $result = $calculator->calculate(
        'gemini-3.5-flash',
        new UsageMetrics,
        UsageDispatchMode::OnDemand,
    );

    expect($result->status)->toBe(PricingStatus::MissingUsage)
        ->and($result->costUsd)->toBeNull();
});

it('prices veo video by the second without audio by default', function () {
    $calculator = new AiCostCalculator(new AiPricingCatalog(pricingConfig()));

    $result = $calculator->calculate(
        'veo-3.1-fast-generate-001',
        new UsageMetrics(durationSeconds: 8.0),
        UsageDispatchMode::OnDemand,
    );

    expect($result->status)->toBe(PricingStatus::Priced)
        ->and($result->costUsd)->toBe(0.8);
});

it('reads pricing catalog entries for configured models', function () {
    $catalog = new AiPricingCatalog(pricingConfig());

    expect($catalog->isPriced('gemini-3.5-flash'))->toBeTrue()
        ->and($catalog->supportsBatch('gemini-3.5-flash'))->toBeTrue()
        ->and($catalog->isPriced('imagen-3.0-generate-001'))->toBeFalse();
});
