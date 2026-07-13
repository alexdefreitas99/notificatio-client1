<?php

declare(strict_types=1);

use Bm\Notifications\Exceptions\TransportException;
use Bm\Notifications\Http\LaravelHttpTransport;
use Bm\Notifications\Http\RetryPolicy;
use Bm\Notifications\Http\TransportOptions;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;

function transport(): LaravelHttpTransport
{
    /** @var Factory $factory */
    $factory = Http::getFacadeRoot();

    return new LaravelHttpTransport($factory, new RetryPolicy());
}

it('posts json and reports a successful response', function (): void {
    Http::fake(['*' => Http::response('ok', 202)]);

    $response = transport()->post('https://example.com/hook', ['a' => 1], new TransportOptions());

    expect($response->successful)->toBeTrue()
        ->and($response->status)->toBe(202);

    Http::assertSent(fn ($request): bool => $request['a'] === 1
        && $request->hasHeader('Content-Type', 'application/json'));
});

it('returns the final failed response after exhausting retries', function (): void {
    Http::fake(['*' => Http::response('', 500)]);

    $response = transport()->post('https://example.com/hook', [], new TransportOptions(retries: 1, retryDelayMs: 1));

    expect($response->successful)->toBeFalse()
        ->and($response->status)->toBe(500);

    Http::assertSentCount(2);
});

it('translates connection failures into a TransportException', function (): void {
    Http::fake(function (): void {
        throw new Illuminate\Http\Client\ConnectionException('timed out');
    });

    expect(fn () => transport()->post('https://example.com/hook', [], new TransportOptions(retries: 0, retryDelayMs: 1)))
        ->toThrow(TransportException::class);
});
