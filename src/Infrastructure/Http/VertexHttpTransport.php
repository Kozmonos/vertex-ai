<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Infrastructure\Http;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use Kozmonos\VertexAi\Contracts\AccessTokenProvider;
use Kozmonos\VertexAi\Contracts\VertexHttpTransportInterface;
use Kozmonos\VertexAi\Exceptions\VertexException;
use Kozmonos\VertexAi\Vertex\VertexConfig;

final class VertexHttpTransport implements VertexHttpTransportInterface
{
    public function __construct(
        private readonly VertexConfig $config,
        private readonly AccessTokenProvider $tokenProvider,
        private readonly ?Client $client = null,
    ) {}

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function generateContent(string $modelResource, array $body): array
    {
        return $this->post($modelResource, $body, 'generateContent');
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function predict(string $modelResource, array $body): array
    {
        return $this->post($modelResource, $body, 'predict');
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function predictLongRunning(string $modelResource, array $body): array
    {
        return $this->post($modelResource, $body, 'predictLongRunning');
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function fetchPredictOperation(string $modelResource, array $body): array
    {
        return $this->post($modelResource, $body, 'fetchPredictOperation');
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function post(string $modelResource, array $body, string $action): array
    {
        $http = $this->config->http;
        $attempt = 0;

        while (true) {
            $attempt++;

            try {
                $response = $this->httpClient()->post($this->endpointUrl($modelResource, $action), [
                    'headers' => [
                        'Authorization' => 'Bearer '.$this->tokenProvider->fetch(),
                        'Accept' => 'application/json',
                    ],
                    'json' => $body,
                    'http_errors' => false,
                ]);
            } catch (ConnectException $exception) {
                if ($attempt < $http->maxAttempts) {
                    usleep($http->retrySleepMs * 1000 * $attempt);

                    continue;
                }

                throw $exception;
            }

            $status = $response->getStatusCode();
            $rawBody = (string) $response->getBody();
            /** @var array<string, mixed>|null $json */
            $json = json_decode($rawBody, true);

            if ($status >= 200 && $status < 300) {
                return is_array($json) ? $json : [];
            }

            if (($status === 429 || $status >= 500) && $attempt < $http->maxAttempts) {
                usleep($http->retrySleepMs * 1000 * $attempt);

                continue;
            }

            if ($status >= 400 && $status < 500) {
                $error = is_array($json) ? $json['error'] ?? null : null;
                $message = is_array($error) && is_string($error['message'] ?? null)
                    ? $error['message']
                    : $rawBody;

                throw new VertexException(message: $message, statusCode: $status);
            }

            throw new RequestException('Vertex request failed', new \GuzzleHttp\Psr7\Request('POST', 'vertex'), $response);
        }
    }

    private function endpointUrl(string $modelResource, string $action): string
    {
        $endpoint = $this->config->resolvedApiEndpoint();

        return rtrim($endpoint, '/')."/v1/projects/{$this->config->projectId}/locations/{$this->config->location}/{$modelResource}:{$action}";
    }

    private function httpClient(): Client
    {
        return $this->client ?? new Client([
            'timeout' => $this->config->http->timeout,
        ]);
    }
}
