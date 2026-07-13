<?php

declare(strict_types=1);

namespace Bm\Notifications\Channels;

use Bm\Notifications\Application\SendResult;
use Bm\Notifications\Contracts\ChannelCapabilities;
use Bm\Notifications\Contracts\NotificationChannel;
use Bm\Notifications\Domain\Message;

/**
 * Returned for disabled drivers. Silently no-ops every send, returning a
 * "skipped" result so callers never have to special-case a disabled transport.
 */
final class NullChannel implements NotificationChannel
{
    public function __construct(private readonly string $name)
    {
    }

    public function send(Message $message): SendResult
    {
        return SendResult::skipped();
    }

    public function to(string $destination): static
    {
        return $this;
    }

    public function capabilities(): ChannelCapabilities
    {
        return new NullCapabilities();
    }

    public function name(): string
    {
        return $this->name;
    }
}
