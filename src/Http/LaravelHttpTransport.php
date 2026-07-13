<?php

declare(strict_types=1);

namespace Bm\Notifications\Http;

use Bm\Notifications\Contracts\HttpTransport;
use Bm\Notifications\Exceptions\TransportException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Throwable;

/**
 * Laravel HTTP client adapter for {@see HttpTransport}.
 *
 * Owns all timeout/retry/TLS mechanics so channels stay transport-logic free.
 */
final readonly class LaravelHttpTransport implements HttpTransport
{
    public function __construct(
        private Factory $http,
        private RetryPolicy $retryPolicy,
    ) {
    }

    public function post(string $url, array $payload, TransportOptions $options): TransportResponse
    {
        try {
            $response = $this->http
                ->asJson()
                ->timeout($options->timeout)
                ->withHeaders($options->headers)
                ->withOptions(['verify' => $options->verify])
                ->retry(
                    $options->totalAttempts(),
                    fn (int $attempt): int => $this->retryPolicy->delayMs($attempt, $options->retryDelayMs),
                    fn (Throwable $exception, PendingRequest $request): bool => $this->retryPolicy->shouldRetry($exception),
                    throw: false,
                )
                ->post($url, $payload);
        } catch (ConnectionException $exception) {
            throw TransportException::connectionFailed($url, $exception);
        }

        return new TransportResponse(
            status: $response->status(),
            successful: $response->successful(),
            body: $response->body(),
        );
    }
}
