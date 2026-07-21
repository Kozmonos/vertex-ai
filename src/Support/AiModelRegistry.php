<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Support;

use InvalidArgumentException;

final class AiModelRegistry
{
    /**
     * @var list<string>
     */
    private const ASPECT_RATIO_ORDER = [
        '16:9', '9:16', '21:9', '1:1', '4:3', '3:4', '3:2', '2:3', '4:5', '5:4', '1:4', '4:1', '1:8', '8:1', '9:21',
    ];

    /**
     * @param  array<string, mixed>  $catalog
     */
    public function __construct(
        private readonly array $catalog,
    ) {}

    public static function fromDefaults(): self
    {
        return new self(PackageConfig::defaults());
    }

    public function resolve(string $capability, string $configKey): string
    {
        /** @var array<string, array{name?: string, model_id?: string}|string> $models */
        $models = $this->capabilityModels($capability);
        $entry = $models[$configKey] ?? null;

        if (is_array($entry)) {
            return is_string($entry['model_id'] ?? null) ? $entry['model_id'] : $configKey;
        }

        if (is_string($entry)) {
            return $entry;
        }

        return $configKey;
    }

    public function defaultModelKey(string $capability): string
    {
        $section = is_array($this->catalog[$capability] ?? null) ? $this->catalog[$capability] : [];

        return ConfigValue::string($section['default_model_key'] ?? null);
    }

    public function defaultTextModelKey(): string
    {
        $section = is_array($this->catalog['text'] ?? null) ? $this->catalog['text'] : [];
        $default = $section['default_model'] ?? null;

        return is_string($default) && $default !== '' ? $default : 'vertex-gemini-3.1-pro';
    }

    /**
     * @return array<string, string>
     */
    public function options(string $capability): array
    {
        $models = $this->capabilityModels($capability);
        $options = [];

        foreach ($models as $key => $entry) {
            $options[$key] = is_array($entry) ? ($entry['name'] ?? $key) : (string) $entry;
        }

        return $options;
    }

    /**
     * @return list<string>
     */
    public function aspectRatios(string $capability, string $modelKey): array
    {
        $entry = $this->modelEntry($capability, $modelKey);
        $ratios = $entry['aspect_ratios'] ?? null;

        if (! is_array($ratios) || $ratios === []) {
            return ['16:9', '9:16'];
        }

        /** @var list<string> $stringRatios */
        $stringRatios = array_values(array_filter($ratios, is_string(...)));

        return $this->sortAspectRatios($stringRatios);
    }

    /**
     * @return list<int>
     */
    public function durationSeconds(string $modelKey): array
    {
        $entry = $this->modelEntry('video', $modelKey);
        $durations = $entry['duration_seconds'] ?? null;

        if (! is_array($durations) || $durations === []) {
            return [8];
        }

        $normalized = array_values(array_unique(array_map(
            static fn (mixed $value): int => ConfigValue::int($value, 8),
            $durations,
        )));
        sort($normalized);

        return $normalized;
    }

    public function assertAspectRatioSupported(string $capability, string $modelKey, string $aspectRatio): void
    {
        if (! in_array($aspectRatio, $this->aspectRatios($capability, $modelKey), true)) {
            throw new InvalidArgumentException("Aspect ratio [{$aspectRatio}] is not supported by model [{$modelKey}].");
        }
    }

    public function isGeminiImageModel(string $apiModelId): bool
    {
        return str_contains($apiModelId, 'flash-image') || str_contains($apiModelId, 'pro-image');
    }

    /**
     * @return array<string, array{name?: string, model_id?: string}|string>
     */
    private function capabilityModels(string $capability): array
    {
        $section = is_array($this->catalog[$capability] ?? null) ? $this->catalog[$capability] : [];
        $models = $section['models'] ?? [];

        if (! is_array($models)) {
            return [];
        }

        /** @var array<string, array{name?: string, model_id?: string}|string> $typedModels */
        $typedModels = $models;

        return $typedModels;
    }

    /**
     * @return array<string, mixed>
     */
    private function modelEntry(string $capability, string $modelKey): array
    {
        $models = $this->capabilityModels($capability);
        $entry = $models[$modelKey] ?? null;

        return is_array($entry) ? $entry : [];
    }

    /**
     * @param  list<string>  $ratios
     * @return list<string>
     */
    private function sortAspectRatios(array $ratios): array
    {
        $order = array_flip(self::ASPECT_RATIO_ORDER);

        usort($ratios, static function (string $left, string $right) use ($order): int {
            return ($order[$left] ?? 999) <=> ($order[$right] ?? 999);
        });

        return array_values(array_unique($ratios));
    }
}
