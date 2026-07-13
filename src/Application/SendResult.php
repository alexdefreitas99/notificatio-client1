<?php

declare(strict_types=1);

namespace Bm\Notifications\Application;

/**
 * Immutable outcome of a send attempt.
 *
 * Returned from {@see \Bm\Notifications\Contracts\NotificationChannel::send()}.
 * When throw-on-failure is disabled, a failed result is returned instead of an
 * exception being thrown, so callers can inspect the outcome.
 */
final readonly class SendResult
{
    public function __construct(
        public bool $successful,
        public ?int $status = null,
        public ?string $error = null,
        public bool $skipped = false,
    ) {
    }

    public static function success(int $status): self
    {
        return new self(successful: true, status: $status);
    }

    public static function failure(?int $status, string $error): self
    {
        return new self(successful: false, status: $status, error: $error);
    }

    /**
     * A no-op result for disabled drivers: treated as successful, but marked
     * skipped so callers/metrics can distinguish it from a real delivery.
     */
    public static function skipped(): self
    {
        return new self(successful: true, skipped: true);
    }

    public function failed(): bool
    {
        return ! $this->successful;
    }
}
