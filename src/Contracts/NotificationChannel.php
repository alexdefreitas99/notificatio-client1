<?php

declare(strict_types=1);

namespace Bm\Notifications\Contracts;

use Bm\Notifications\Application\SendResult;
use Bm\Notifications\Domain\Message;
use Bm\Notifications\Exceptions\InvalidMessageException;
use Bm\Notifications\Exceptions\TransportException;

/**
 * A single notification transport (Teams, Slack, ...).
 *
 * Implementations receive a domain {@see Message}, render it to their own
 * payload and deliver it. They must never leak vendor payload structures.
 */
interface NotificationChannel
{
    /**
     * @throws InvalidMessageException when the message is not valid for this transport.
     * @throws TransportException when delivery fails and throw-on-failure is enabled.
     */
    public function send(Message $message): SendResult;

    /**
     * Return a copy of this channel bound to an ad-hoc destination, overriding
     * the configured connection endpoint for a single send.
     */
    public function to(string $destination): static;

    public function capabilities(): ChannelCapabilities;
}
