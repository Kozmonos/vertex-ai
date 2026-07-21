<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Vertex;

use Kozmonos\VertexAi\Exceptions\AiProviderException;
use Kozmonos\VertexAi\Support\ConfigValue;

/**
 * Single source of truth for Vertex AI connection settings.
 */
final class VertexConfig
{
    public const API_LOCATION = 'global';

    public function __construct(
        public readonly string $projectId,
        public readonly string $location,
        public readonly string $credentialsPath,
        public readonly string $apiEndpointTemplate,
        public readonly VertexBatchConfig $batch,
        public readonly VertexHttpConfig $http,
        public readonly string $basePath = '',
    ) {}

    /**
     * @param  array<string, mixed>  $config  Full package config array (vertex-ai.php shape).
     */
    public static function fromArray(array $config, string $basePath = ''): self
    {
        $vertex = is_array($config['vertex'] ?? null) ? $config['vertex'] : [];
        $credentialsPath = ConfigValue::string($vertex['credentials_path'] ?? null);

        if ($credentialsPath === '') {
            $google = is_array($config['google'] ?? null) ? $config['google'] : [];
            $credentialsPath = ConfigValue::string($google['credentials_path'] ?? null);
        }

        /** @var array<string, mixed> $batchConfig */
        $batchConfig = is_array($vertex['batch'] ?? null) ? $vertex['batch'] : [];
        /** @var array<string, mixed> $httpConfig */
        $httpConfig = is_array($vertex['http'] ?? null) ? $vertex['http'] : [];

        return new self(
            projectId: ConfigValue::string($vertex['project_id'] ?? null),
            location: ConfigValue::string($vertex['location'] ?? null, self::API_LOCATION),
            credentialsPath: self::resolvePath($credentialsPath, $basePath),
            apiEndpointTemplate: ConfigValue::string($vertex['api_endpoint'] ?? null, 'https://{location}-aiplatform.googleapis.com'),
            batch: VertexBatchConfig::fromArray($batchConfig),
            http: VertexHttpConfig::fromArray($httpConfig),
            basePath: $basePath,
        );
    }

    public static function resolvePath(string $path, string $basePath = ''): string
    {
        if ($path === '') {
            return '';
        }

        if (self::isAbsolutePath($path)) {
            return $path;
        }

        if ($basePath === '') {
            return $path;
        }

        return rtrim($basePath, '/\\').'/'.ltrim($path, '/\\');
    }

    public function resolvedApiEndpoint(): string
    {
        return $this->resolvedApiEndpointForLocation($this->location);
    }

    public function resolvedApiEndpointForLocation(string $location): string
    {
        if ($location === 'global' && str_contains($this->apiEndpointTemplate, '{location}')) {
            return 'https://aiplatform.googleapis.com';
        }

        return str_replace('{location}', $location, $this->apiEndpointTemplate);
    }

    public static function parseLocationFromResourceName(string $resourceName): ?string
    {
        if (preg_match('#/locations/([^/]+)/#', $resourceName, $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }

    public function clientEmail(): ?string
    {
        if ($this->credentialsPath === '' || ! is_readable($this->credentialsPath)) {
            return null;
        }

        $raw = file_get_contents($this->credentialsPath);

        if ($raw === false) {
            return null;
        }

        $credentials = json_decode($raw, true);

        if (! is_array($credentials)) {
            return null;
        }

        $email = $credentials['client_email'] ?? null;

        return is_string($email) && trim($email) !== '' ? trim($email) : null;
    }

    public function isBatchReady(): bool
    {
        return $this->batch->gcsBucket !== '';
    }

    public function assertReady(): void
    {
        if ($this->projectId === '') {
            throw new AiProviderException('Vertex project_id is not configured.');
        }

        if ($this->credentialsPath === '' || ! is_readable($this->credentialsPath)) {
            throw new AiProviderException('Vertex credentials path is not configured or readable.');
        }
    }

    public function assertBatchReady(): void
    {
        $this->assertReady();

        if (! $this->isBatchReady()) {
            throw new AiProviderException('Vertex batch GCS bucket is not configured.');
        }
    }

    public function batchBucketLocation(): string
    {
        if ($this->batch->bucketLocation !== '') {
            return strtoupper($this->batch->bucketLocation);
        }

        if ($this->location === 'global') {
            return 'US';
        }

        return strtoupper($this->location);
    }

    private static function isAbsolutePath(string $path): bool
    {
        if (str_starts_with($path, '/')) {
            return true;
        }

        return strlen($path) > 2
            && ctype_alpha($path[0])
            && $path[1] === ':'
            && ($path[2] === '\\' || $path[2] === '/');
    }
}
