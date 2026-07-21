<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Support;

use Kozmonos\VertexAi\Contracts\ReferenceImageLoader;
use Kozmonos\VertexAi\Exceptions\AiProviderException;

final class HttpReferenceImageLoader implements ReferenceImageLoader
{
    /**
     * @param  list<string>  $allowedHosts
     */
    public function __construct(
        private readonly array $allowedHosts = [],
        private readonly ?\GuzzleHttp\Client $client = null,
    ) {}

    /**
     * @return array{mime_type: string, bytes: string}
     */
    public function read(string $url): array
    {
        $contents = $this->download($url);

        return [
            'mime_type' => $this->guessMimeType($contents, $url),
            'bytes' => $contents,
        ];
    }

    /**
     * @return array{mime_type: string, base64: string}
     */
    public function fromUrl(string $url): array
    {
        $read = $this->read($url);

        return [
            'mime_type' => $read['mime_type'],
            'base64' => base64_encode($read['bytes']),
        ];
    }

    private function download(string $url): string
    {
        if (str_starts_with($url, 'data:')) {
            $commaPosition = strpos($url, ',');

            if ($commaPosition === false) {
                throw new AiProviderException('Invalid data URI for reference image.');
            }

            $decoded = base64_decode(substr($url, $commaPosition + 1), true);

            if ($decoded === false || $decoded === '') {
                throw new AiProviderException('Failed to decode data URI reference image.');
            }

            return $decoded;
        }

        $this->assertAllowedHost($url);

        $response = ($this->client ?? new \GuzzleHttp\Client(['timeout' => 60]))->get($url, ['http_errors' => false]);

        if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
            throw new AiProviderException("Failed to download reference image [{$url}].");
        }

        return (string) $response->getBody();
    }

    private function assertAllowedHost(string $url): void
    {
        $scheme = parse_url($url, PHP_URL_SCHEME);

        if (! is_string($scheme) || ! in_array(strtolower($scheme), ['http', 'https'], true)) {
            throw new AiProviderException('Reference image URL must use http or https.');
        }

        if ($this->allowedHosts === []) {
            throw new AiProviderException(
                'Outbound reference image downloads are disabled until vertex-ai.outbound.allowed_hosts is configured.',
            );
        }

        $host = parse_url($url, PHP_URL_HOST);

        if (! is_string($host) || ! in_array($host, $this->allowedHosts, true)) {
            throw new AiProviderException("Outbound URL host [{$host}] is not allowed.");
        }
    }

    private function guessMimeType(string $contents, string $url): string
    {
        if (str_starts_with($contents, "\x89PNG")) {
            return 'image/png';
        }

        if (str_starts_with($contents, "\xFF\xD8\xFF")) {
            return 'image/jpeg';
        }

        if (str_contains(mb_strtolower($url), '.jpg') || str_contains(mb_strtolower($url), '.jpeg')) {
            return 'image/jpeg';
        }

        return 'image/png';
    }
}
