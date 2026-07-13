<?php

declare(strict_types=1);

namespace Bm\Notifications\Exceptions;

use Throwable;

/**
 * Thrown when a transport fails to deliver a message (connection error, or a
 * non-2xx response when throw-on-failure is enabled).
 */
final class TransportException extends NotificationException
{
    public function __construct(
        string $message,
        public readonly ?int $status = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function connectionFailed(string $channel, Throwable $previous): self
    {
        return new self(
            "The [{$channel}] channel could not reach its destination: {$previous->getMessage()}",
            previous: $previous,
        );
    }

    public static function unexpectedStatus(string $channel, int $status): self
    {
        return new self(
            "The [{$channel}] channel received an unexpected HTTP status [{$status}].",
            status: $status,
        );
    }
}
