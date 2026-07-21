<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Deepgram;

use GuzzleHttp\Client;
use Kozmonos\VertexAi\Contracts\SpeechToTextProvider;
use Kozmonos\VertexAi\Data\TranscriptResult;
use Kozmonos\VertexAi\Exceptions\AiProviderException;
use Psr\Http\Message\ResponseInterface;

final class DeepgramSttProvider implements SpeechToTextProvider
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $endpoint,
        private readonly int $timeout = 300,
        private readonly ?Client $client = null,
    ) {}

    public function transcribe(string $audioUrl): TranscriptResult
    {
        $response = ($this->client ?? new Client())->post($this->endpoint, [
            'headers' => [
                'Authorization' => 'Token '.$this->apiKey,
                'Accept' => 'application/json',
            ],
            'json' => ['url' => $audioUrl],
            'timeout' => $this->timeout,
            'http_errors' => false,
        ]);

        return $this->transcriptFromResponse($response);
    }

    public function transcribeContents(string $audioContents, string $contentType = 'audio/mpeg'): TranscriptResult
    {
        $response = ($this->client ?? new Client())->post($this->endpoint.'?model=nova-2', [
            'headers' => [
                'Authorization' => 'Token '.$this->apiKey,
                'Accept' => 'application/json',
                'Content-Type' => $contentType,
            ],
            'body' => $audioContents,
            'timeout' => $this->timeout,
            'http_errors' => false,
        ]);

        return $this->transcriptFromResponse($response);
    }

    private function transcriptFromResponse(ResponseInterface $response): TranscriptResult
    {
        if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
            throw new AiProviderException('Deepgram transcription request failed: '.(string) $response->getBody());
        }

        /** @var array<string, mixed> $rawResponse */
        $rawResponse = json_decode((string) $response->getBody(), true) ?? [];
        $alternative = $this->firstAlternative($rawResponse);

        return new TranscriptResult(
            transcript: is_string($alternative['transcript'] ?? null) ? $alternative['transcript'] : '',
            words: $this->parseWords($alternative),
            rawResponse: $rawResponse,
        );
    }

    /**
     * @param  array<string, mixed>  $alternative
     * @return list<array{word: string, start: float, end: float}>
     */
    private function parseWords(array $alternative): array
    {
        $words = [];
        $rawWords = $alternative['words'] ?? [];

        if (! is_array($rawWords)) {
            return $words;
        }

        foreach ($rawWords as $word) {
            if (! is_array($word)) {
                continue;
            }

            $words[] = [
                'word' => is_string($word['word'] ?? null) ? $word['word'] : '',
                'start' => is_numeric($word['start'] ?? null) ? (float) $word['start'] : 0.0,
                'end' => is_numeric($word['end'] ?? null) ? (float) $word['end'] : 0.0,
            ];
        }

        return $words;
    }

    /**
     * @param  array<string, mixed>  $rawResponse
     * @return array<string, mixed>
     */
    private function firstAlternative(array $rawResponse): array
    {
        $results = $rawResponse['results'] ?? null;

        if (! is_array($results)) {
            return [];
        }

        $channels = $results['channels'] ?? null;

        if (! is_array($channels) || ! isset($channels[0]) || ! is_array($channels[0])) {
            return [];
        }

        $alternatives = $channels[0]['alternatives'] ?? null;

        if (! is_array($alternatives) || ! isset($alternatives[0]) || ! is_array($alternatives[0])) {
            return [];
        }

        /** @var array<string, mixed> $alternative */
        $alternative = $alternatives[0];

        return $alternative;
    }
}
