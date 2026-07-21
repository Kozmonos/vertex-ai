<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Contracts;

interface GcsObjectStoreInterface
{
    public function upload(string $objectName, string $body, string $contentType): string;

    public function download(string $bucket, string $objectName): string;

    /**
     * @return list<string>
     */
    public function listByPrefix(string $bucket, string $prefix): array;

    public function ensureBucketExists(string $bucket, string $location): void;
}
