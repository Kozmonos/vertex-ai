<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Contracts;

interface VertexHttpTransportInterface
{
    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function generateContent(string $modelResource, array $body): array;

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function predict(string $modelResource, array $body): array;

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function predictLongRunning(string $modelResource, array $body): array;

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function fetchPredictOperation(string $modelResource, array $body): array;
}
