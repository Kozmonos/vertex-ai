<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Infrastructure\Auth;

use Google\Auth\Credentials\ServiceAccountCredentials;
use Kozmonos\VertexAi\Contracts\AccessTokenProvider;
use Kozmonos\VertexAi\Exceptions\AiProviderException;
use Kozmonos\VertexAi\Vertex\VertexConfig;

final class GoogleAuthTokenProvider implements AccessTokenProvider
{
    private ?string $cachedToken = null;

    public function __construct(
        private readonly VertexConfig $config,
        private readonly ?string $forcedToken = null,
    ) {}

    public function fetch(): string
    {
        if ($this->cachedToken !== null) {
            return $this->cachedToken;
        }

        if ($this->forcedToken !== null) {
            $this->cachedToken = $this->forcedToken;

            return $this->cachedToken;
        }

        $this->config->assertReady();

        $credentials = new ServiceAccountCredentials(
            'https://www.googleapis.com/auth/cloud-platform',
            $this->config->credentialsPath,
        );

        $token = $credentials->fetchAuthToken();
        $accessToken = $token['access_token'] ?? null;

        if (! is_string($accessToken) || $accessToken === '') {
            throw new AiProviderException('Vertex token response did not include an access_token.');
        }

        $this->cachedToken = $accessToken;

        return $this->cachedToken;
    }
}
