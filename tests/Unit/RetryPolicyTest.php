<?php

declare(strict_types=1);

use Bm\Notifications\Http\RetryPolicy;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Client\Request;

function requestExceptionWithStatus(int $status): RequestException
{
    $psr = new GuzzleHttp\Psr7\Response($status);

    return new RequestException(new Response($psr));
}

it('retries on connection exceptions', function (): void {
    expect((new RetryPolicy())->shouldRetry(new ConnectionException('boom')))->toBeTrue();
});

it('retries on transient http statuses', function (): void {
    $policy = new RetryPolicy();

    expect($policy->shouldRetry(requestExceptionWithStatus(503)))->toBeTrue()
        ->and($policy->shouldRetry(requestExceptionWithStatus(429)))->toBeTrue();
});

it('does not retry on client errors like 400', function (): void {
    expect((new RetryPolicy())->shouldRetry(requestExceptionWithStatus(400)))->toBeFalse();
});

it('uses exponential backoff', function (): void {
    $policy = new RetryPolicy();

    expect($policy->delayMs(1, 200))->toBe(200)
        ->and($policy->delayMs(2, 200))->toBe(400)
        ->and($policy->delayMs(3, 200))->toBe(800);
});
