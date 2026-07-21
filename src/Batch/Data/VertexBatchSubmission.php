<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Batch\Data;

final readonly class VertexBatchSubmission
{
    public function __construct(
        public string $vertexJobName,
        public string $inputGcsUri,
        public string $outputGcsUriPrefix,
    ) {}

    /**
     * @param  array{vertex_job_name: string, input_gcs_uri: string, output_gcs_uri_prefix: string}  $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            vertexJobName: $payload['vertex_job_name'],
            inputGcsUri: $payload['input_gcs_uri'],
            outputGcsUriPrefix: $payload['output_gcs_uri_prefix'],
        );
    }
}
