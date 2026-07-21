<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Google;

use GuzzleHttp\Client;
use Kozmonos\VertexAi\Contracts\AccessTokenProvider;
use Kozmonos\VertexAi\Contracts\TextToSpeechProvider;
use Kozmonos\VertexAi\Contracts\TtsVoiceCatalog;
use Kozmonos\VertexAi\Data\SpeechResult;
use Kozmonos\VertexAi\Support\ConfigValue;
use Kozmonos\VertexAi\Support\SsmlEscaper;
use Kozmonos\VertexAi\Support\TtsHttpRetry;

final class GoogleCloudTtsProvider implements TextToSpeechProvider
{
    public function __construct(
        private readonly AccessTokenProvider $tokenProvider,
        private readonly TtsVoiceCatalog $voices,
        private readonly string $endpoint,
        private readonly int $timeout = 120,
        private readonly int $maxAttempts = 5,
        private readonly int $retrySleepMs = 2000,
        private readonly ?Client $client = null,
    ) {}

    public function synthesize(string $text, string $voiceId, ?string $instruction = null): SpeechResult
    {
        $voice = $this->voices->resolve($voiceId);

        $body = [
            'input' => ['text' => $text],
            'voice' => [
                'languageCode' => ConfigValue::string($voice['language'] ?? null, 'en-US'),
                'name' => ConfigValue::string($voice['voice_id'] ?? null),
            ],
            'audioConfig' => [
                'audioEncoding' => 'MP3',
                'speakingRate' => is_numeric($voice['speed'] ?? null) ? (float) $voice['speed'] : 1.0,
            ],
        ];

        if ($instruction !== null) {
            $body['input']['ssml'] = SsmlEscaper::speak($instruction, $text);
            unset($body['input']['text']);
        }

        $response = TtsHttpRetry::run(
            fn () => ($this->client ?? new Client())->post($this->endpoint, [
                'headers' => [
                    'Authorization' => 'Bearer '.$this->tokenProvider->fetch(),
                    'Accept' => 'application/json',
                ],
                'json' => $body,
                'timeout' => $this->timeout,
                'http_errors' => false,
            ]),
            $this->maxAttempts,
            $this->retrySleepMs,
        );

        TtsHttpRetry::throwOnFailure($response, 'Google TTS request failed');

        /** @var array<string, mixed> $rawResponse */
        $rawResponse = json_decode((string) $response->getBody(), true) ?? [];
        $audioContent = is_string($rawResponse['audioContent'] ?? null) ? $rawResponse['audioContent'] : '';

        return new SpeechResult(
            audioUrl: $audioContent !== '' ? "data:audio/mp3;base64,{$audioContent}" : '',
            rawResponse: $rawResponse,
            audioBase64: $audioContent !== '' ? $audioContent : null,
        );
    }
}
