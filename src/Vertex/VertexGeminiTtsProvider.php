<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Vertex;

use GuzzleHttp\Client;
use Kozmonos\VertexAi\Contracts\AccessTokenProvider;
use Kozmonos\VertexAi\Contracts\TextToSpeechProvider;
use Kozmonos\VertexAi\Contracts\TtsVoiceCatalog;
use Kozmonos\VertexAi\Data\SpeechResult;
use Kozmonos\VertexAi\Support\ConfigValue;
use Kozmonos\VertexAi\Support\TtsHttpRetry;
use RuntimeException;

final class VertexGeminiTtsProvider implements TextToSpeechProvider
{
    /** @var list<string> */
    private const GEMINI_TTS_MODELS = [
        'gemini-3.1-flash-tts-preview',
        'gemini-2.5-flash-tts',
        'gemini-2.5-pro-tts',
        'gemini-2.5-flash-lite-preview-tts',
        'gemini-2.5-flash-preview-tts',
        'gemini-2.5-pro-preview-tts',
    ];

    public function __construct(
        private readonly AccessTokenProvider $tokenProvider,
        private readonly TtsVoiceCatalog $voices,
        private readonly VertexConfig $config,
        private readonly int $timeout = 120,
        private readonly int $maxAttempts = 5,
        private readonly int $retrySleepMs = 2000,
        private readonly ?Client $client = null,
    ) {}

    public function synthesize(string $text, string $voiceId, ?string $instruction = null): SpeechResult
    {
        $voice = $this->resolveVoice($voiceId);
        $modelId = in_array($voice['model'], self::GEMINI_TTS_MODELS, true)
            ? $voice['model']
            : 'gemini-2.5-flash-preview-tts';

        $body = [
            'input' => ['text' => $text],
            'voice' => [
                'languageCode' => $this->languageCode($voice['locale'], $voice['language']),
                'name' => $voice['voice_id'],
                'model_name' => $modelId,
            ],
            'audioConfig' => [
                'audioEncoding' => 'LINEAR16',
                'speakingRate' => $voice['speed'],
            ],
        ];

        if ($instruction !== null && $instruction !== '') {
            $body['input']['prompt'] = $instruction;
        }

        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$this->tokenProvider->fetch(),
        ];

        if ($this->config->projectId !== '') {
            $headers['X-Goog-User-Project'] = $this->config->projectId;
        }

        $response = TtsHttpRetry::run(
            fn () => ($this->client ?? new Client())->post($this->endpointUrl(), [
                'headers' => $headers,
                'json' => $body,
                'timeout' => $this->timeout,
                'http_errors' => false,
            ]),
            $this->maxAttempts,
            $this->retrySleepMs,
        );

        TtsHttpRetry::throwOnFailure($response, 'Vertex Gemini TTS request failed');

        /** @var array<string, mixed> $rawResponse */
        $rawResponse = json_decode((string) $response->getBody(), true) ?? [];
        $audioContent = is_string($rawResponse['audioContent'] ?? null) ? $rawResponse['audioContent'] : '';

        return new SpeechResult(
            audioUrl: $audioContent !== '' ? "data:audio/wav;base64,{$audioContent}" : '',
            rawResponse: $rawResponse,
            audioBase64: $audioContent !== '' ? $audioContent : null,
        );
    }

    /**
     * @return array{id: string, provider: string, model: string, voice_id: string, language: string, locale: string, speed: float}
     */
    private function resolveVoice(string $voiceId): array
    {
        $voice = $this->voices->resolve($voiceId);
        $provider = is_string($voice['provider'] ?? null) ? $voice['provider'] : '';

        if ($provider !== 'vertex') {
            throw new RuntimeException("Voice [{$voiceId}] is not a Vertex catalog voice.");
        }

        return [
            'id' => ConfigValue::string($voice['id'] ?? null),
            'provider' => $provider,
            'model' => ConfigValue::string($voice['model'] ?? null, 'gemini-3.1-flash-tts-preview'),
            'voice_id' => ConfigValue::string($voice['voice_id'] ?? null),
            'language' => ConfigValue::string($voice['language'] ?? null, 'en'),
            'locale' => ConfigValue::string($voice['locale'] ?? null, 'en-US'),
            'speed' => is_numeric($voice['speed'] ?? null) ? (float) $voice['speed'] : 1.0,
        ];
    }

    private function languageCode(string $locale, string $language): string
    {
        if ($locale !== '') {
            return $locale;
        }

        return match ($language) {
            'tr' => 'tr-TR',
            default => 'en-US',
        };
    }

    /**
     * Cloud Text-to-Speech Gemini-TTS endpoint selection.
     *
     * @see https://cloud.google.com/text-to-speech/docs/gemini-tts#available_regions
     */
    private function endpointUrl(): string
    {
        $host = $this->config->location === 'global'
            ? 'texttospeech.googleapis.com'
            : "{$this->config->location}-texttospeech.googleapis.com";

        return "https://{$host}/v1/text:synthesize";
    }
}
