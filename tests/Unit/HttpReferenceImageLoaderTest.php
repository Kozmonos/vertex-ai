<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Kozmonos\VertexAi\Exceptions\AiProviderException;
use Kozmonos\VertexAi\Support\HttpReferenceImageLoader;
use Kozmonos\VertexAi\Support\SsmlEscaper;

it('blocks outbound http downloads without an allowlist', function () {
    $loader = new HttpReferenceImageLoader([]);

    expect(fn () => $loader->read('https://cdn.example.test/reference.png'))
        ->toThrow(AiProviderException::class, 'allowed_hosts');
});

it('downloads reference images only from allowed hosts', function () {
    $mock = new MockHandler([
        new Response(200, [], 'png-bytes'),
    ]);
    $client = new Client(['handler' => HandlerStack::create($mock)]);
    $loader = new HttpReferenceImageLoader(['cdn.example.test'], $client);

    $read = $loader->read('https://cdn.example.test/reference.png');

    expect($read['bytes'])->toBe('png-bytes')
        ->and($read['mime_type'])->toBe('image/png');
});

it('allows data uri reference images without an allowlist', function () {
    $loader = new HttpReferenceImageLoader([]);
    $dataUri = 'data:image/png;base64,'.base64_encode('png-bytes');

    $read = $loader->read($dataUri);

    expect($read['bytes'])->toBe('png-bytes');
});

it('escapes ssml reserved characters', function () {
    expect(SsmlEscaper::speak('Say <hello> & "hi"', 'world'))
        ->toBe('<speak>Say &lt;hello&gt; &amp; &quot;hi&quot; world</speak>');
});
