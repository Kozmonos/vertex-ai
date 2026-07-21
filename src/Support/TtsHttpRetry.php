<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Support;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

final class TtsHttpRetry
{
    /**
     * @param  callable():ResponseInterface  $request
     */
    public static function run(callable $request, int $maxAttempts = 5, int $retrySleepMs = 2000): ResponseInterface
    {
        $attempt = 0;

        while (true) {
            $attempt++;

            try {
                $response = $request();
            } catch (ConnectException $exception) {
                if ($attempt < $maxAttempts) {
                    usleep($retrySleepMs * 1000 * $attempt);

                    continue;
                }

                throw $exception;
            }

            if (self::isRetryableResponse($response) && $attempt < $maxAttempts) {
                usleep($retrySleepMs * 1000 * $attempt);

                continue;
            }

            return $response;
        }
    }

    public static function isRetryableResponse(ResponseInterface $response): bool
    {
        return $response->getStatusCode() === 429 || $response->getStatusCode() >= 500;
    }

    public static function throwOnFailure(ResponseInterface $response, string $label): void
    {
        if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
            return;
        }

        throw new RuntimeException("{$label}: ".(string) $response->getBody());
    }
}
