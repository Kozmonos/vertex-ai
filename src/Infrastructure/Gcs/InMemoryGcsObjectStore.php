<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Infrastructure\Gcs;

use Kozmonos\VertexAi\Contracts\GcsObjectStoreInterface;
use Kozmonos\VertexAi\Exceptions\AiProviderException;

final class InMemoryGcsObjectStore implements GcsObjectStoreInterface
{
    /** @var array<string, array<string, string>> */
    private array $objects = [];

    public function __construct(
        private readonly string $defaultBucket = 'test-batch-bucket',
    ) {}

    public function upload(string $objectName, string $body, string $contentType): string
    {
        $this->objects[$this->defaultBucket][$objectName] = $body;

        return "gs://{$this->defaultBucket}/{$objectName}";
    }

    public function download(string $bucket, string $objectName): string
    {
        if (! isset($this->objects[$bucket][$objectName])) {
            throw new AiProviderException("GCS object [{$bucket}/{$objectName}] not found.");
        }

        return $this->objects[$bucket][$objectName];
    }

    public function listByPrefix(string $bucket, string $prefix): array
    {
        $names = [];
        $bucketObjects = $this->objects[$bucket] ?? [];

        foreach (array_keys($bucketObjects) as $name) {
            if (str_starts_with($name, $prefix)) {
                $names[] = $name;
            }
        }

        return $names;
    }

    public function ensureBucketExists(string $bucket, string $location): void
    {
        $this->objects[$bucket] ??= [];
    }

    public function put(string $bucket, string $objectName, string $body): void
    {
        $this->objects[$bucket][$objectName] = $body;
    }
}
