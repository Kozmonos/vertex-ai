<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Infrastructure\Gcs;

use Google\Cloud\Storage\StorageClient;
use Kozmonos\VertexAi\Contracts\GcsObjectStoreInterface;
use Kozmonos\VertexAi\Exceptions\AiProviderException;
use Kozmonos\VertexAi\Vertex\VertexConfig;

final class GoogleCloudGcsObjectStore implements GcsObjectStoreInterface
{
    private ?StorageClient $client = null;

    public function __construct(
        private readonly VertexConfig $config,
    ) {}

    public function upload(string $objectName, string $body, string $contentType): string
    {
        $bucketName = $this->bucketName();
        $this->ensureBucketExists($bucketName, $this->config->batchBucketLocation());

        $this->storage()->bucket($bucketName)->upload($body, [
            'name' => $objectName,
            'metadata' => ['contentType' => $contentType],
        ]);

        return "gs://{$bucketName}/{$objectName}";
    }

    public function download(string $bucket, string $objectName): string
    {
        $object = $this->storage()->bucket($bucket)->object($objectName);

        if (! $object->exists()) {
            throw new AiProviderException("GCS object [{$bucket}/{$objectName}] not found.");
        }

        return (string) $object->downloadAsString();
    }

    public function listByPrefix(string $bucket, string $prefix): array
    {
        $names = [];

        foreach ($this->storage()->bucket($bucket)->objects(['prefix' => $prefix]) as $object) {
            $names[] = $object->name();
        }

        return $names;
    }

    public function ensureBucketExists(string $bucket, string $location): void
    {
        if (! $this->config->batch->ensureBucket) {
            return;
        }

        $bucketObject = $this->storage()->bucket($bucket);

        if ($bucketObject->exists()) {
            return;
        }

        try {
            $this->storage()->createBucket($bucket, [
                'location' => $location,
                'storageClass' => 'STANDARD',
            ]);
        } catch (\Throwable $exception) {
            if (! str_contains($exception->getMessage(), '409')) {
                throw new AiProviderException('Failed to create Vertex batch GCS bucket: '.$exception->getMessage(), 0, $exception);
            }
        }
    }

    private function bucketName(): string
    {
        $this->config->assertBatchReady();

        return $this->config->batch->gcsBucket;
    }

    private function storage(): StorageClient
    {
        if ($this->client !== null) {
            return $this->client;
        }

        $this->config->assertReady();

        $this->client = new StorageClient([
            'keyFilePath' => $this->config->credentialsPath,
        ]);

        return $this->client;
    }
}
