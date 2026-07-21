<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Batch\Data;

final readonly class BatchRequestLine
{
    /**
     * @param  array<string, mixed>  $request
     */
    public function __construct(
        public string $key,
        public array $request,
    ) {}

    /**
     * @return array{key: string, request: array<string, mixed>}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'request' => $this->request,
        ];
    }
}
