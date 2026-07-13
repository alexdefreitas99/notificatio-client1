<?php

declare(strict_types=1);

namespace Bm\Notifications\Exceptions;

/**
 * Thrown when a message cannot be delivered by a transport because it is
 * structurally invalid for that transport (programmer error).
 */
final class InvalidMessageException extends NotificationException
{
    public static function empty(): self
    {
        return new self('The message has no content to send (requires at least a title, text, facts or sections).');
    }

    public static function missingDestination(string $channel): self
    {
        return new self("No destination/webhook configured for the [{$channel}] channel.");
    }
}
