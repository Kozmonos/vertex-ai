<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Pricing;

final class AiPricingCatalog
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        private readonly array $config,
    ) {}

    /**
     * @return array<string, mixed>|null
     */
    public function model(string $modelId): ?array
    {
        /** @var array<string, array<string, mixed>> $models */
        $models = $this->config['models'] ?? [];

        return $models[$modelId] ?? null;
    }

    public function supportsBatch(string $modelId): bool
    {
        $model = $this->model($modelId);

        return (bool) ($model['supports_batch'] ?? false);
    }

    public function batchDiscount(): float
    {
        $discount = $this->config['batch_discount'] ?? 0.5;

        return is_numeric($discount) ? (float) $discount : 0.5;
    }

    public function billing(string $modelId): ?string
    {
        $model = $this->model($modelId);

        return is_string($model['billing'] ?? null) ? $model['billing'] : null;
    }

    /**
     * @return array<string, float|int>|null
     */
    public function standardRates(string $modelId): ?array
    {
        $model = $this->model($modelId);
        $standard = $model['standard'] ?? null;

        if (! is_array($standard)) {
            return null;
        }

        $rates = [];

        foreach ($standard as $key => $value) {
            if (is_string($key) && is_numeric($value)) {
                $rates[$key] = str_contains($key, 'threshold') ? (int) $value : (float) $value;
            }
        }

        return $rates === [] ? null : $rates;
    }

    public function isPriced(string $modelId): bool
    {
        return $this->model($modelId) !== null && $this->standardRates($modelId) !== null;
    }
}
