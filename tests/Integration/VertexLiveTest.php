<?php

declare(strict_types=1);

use Kozmonos\VertexAi\Infrastructure\Auth\GoogleAuthTokenProvider;

beforeEach(function (): void {
    skipUnlessIntegrationEnvConfigured();
});

describe('Vertex live smoke', function (): void {
    it('fetches a Google Cloud access token from the service account', function (): void {
        $token = (new GoogleAuthTokenProvider(liveVertexConfig()))->fetch();

        expect($token)->not->toBeEmpty();
    })->group('integration');

    it('returns merhaba for a one-word reply prompt', function (): void {
        $result = liveTextProvider()->generateText(
            systemPrompt: 'Reply with exactly one word. No punctuation or extra text.',
            userPrompt: 'Say merhaba',
            modelId: 'vertex-gemini-3.5-flash',
            responseSchema: [],
            imageBase64: null,
            config: liveCheapTextConfig(),
        );

        expect(trim($result->text))->not->toBe('')
            ->and(mb_strtolower(trim($result->text)))->toContain('merhaba');
    })->group('integration');

    it('describes a reference image in a few words', function (): void {
        $fixture = liveFixturePath('red-square.png');

        expect(is_readable($fixture))->toBeTrue();

        $imageBase64 = base64_encode((string) file_get_contents($fixture));

        $result = liveTextProvider()->generateText(
            systemPrompt: 'Answer in exactly three English words. No punctuation.',
            userPrompt: 'What color dominates this image?',
            modelId: 'vertex-gemini-3.5-flash',
            responseSchema: [],
            imageBase64: $imageBase64,
            config: liveCheapTextConfig(),
        );

        $text = mb_strtolower(trim($result->text));

        expect($text)->not->toBe('')
            ->and($text)->toMatch('/red|crimson|scarlet|maroon|burgundy|orange/i');
    })->group('integration');
})->group('integration');
