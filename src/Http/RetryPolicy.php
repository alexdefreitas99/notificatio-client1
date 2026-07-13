<?php

declare(strict_types=1);

namespace Bm\Notifications\Http;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Throwable;

/**
 * Decides whether a failed attempt should be retried and how long to wait.
 *
 * Retries on connection errors and on a configurable set of transient HTTP
 * statuses (429 + 5xx by default), using exponential backoff.
 */
final readonly class RetryPolicy
{
    /**
     * @param  list<int>  $retryableStatuses
     */
    public function __construct(
        private array $retryableStatuses = [429, 500, 502, 503, 504],
    ) {
    }

    public function shouldRetry(Throwable $exception): bool
    {
        if ($exception instanceof ConnectionException) {
            return true;
        }

        if ($exception instanceof RequestException && $exception->response !== null) {
            return in_array($exception->response->status(), $this->retryableStatuses, true);
        }

        return false;
    }

    /**
     * Exponential backoff: base, 2×base, 4×base, ... (in milliseconds).
     */
    public function delayMs(int $attempt, int $baseMs): int
    {
        $attempt = max(1, $attempt);

        return $baseMs * (2 ** ($attempt - 1));
    }
}
