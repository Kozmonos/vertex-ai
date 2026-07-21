<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Vertex;

use Kozmonos\VertexAi\Support\ConfigValue;

final readonly class VertexBatchConfig
{
    public function __construct(
        public string $gcsBucket = '',
        public string $gcsUploadEndpoint = 'https://storage.googleapis.com',
        public bool $ensureBucket = true,
        public string $bucketLocation = '',
        public int $referenceCacheTtl = 604800,
    ) {}

    /**
     * @param  array<string, mixed>  $config
     */
    public static function fromArray(array $config): self
    {
        return new self(
            gcsBucket: ConfigValue::string($config['gcs_bucket'] ?? null),
            gcsUploadEndpoint: ConfigValue::string($config['gcs_upload_endpoint'] ?? null, 'https://storage.googleapis.com'),
            ensureBucket: ConfigValue::bool($config['ensure_bucket'] ?? null, true),
            bucketLocation: ConfigValue::string($config['bucket_location'] ?? null),
            referenceCacheTtl: ConfigValue::int($config['reference_cache_ttl'] ?? null, 604800),
        );
    }
}
