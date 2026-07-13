<?php

declare(strict_types=1);

namespace Bm\Notifications\Testing;

use Bm\Notifications\Application\SendResult;
use Bm\Notifications\Channels\Teams\TeamsCapabilities;
use Bm\Notifications\Contracts\ChannelCapabilities;
use Bm\Notifications\Contracts\NotificationChannel;
use Bm\Notifications\Domain\Message;

/**
 * A channel that records sends into its parent {@see FakeNotificationClient}
 * instead of performing any I/O.
 */
final class FakeChannel implements NotificationChannel
{
    private ?string $destination = null;

    public function __construct(
        private readonly FakeNotificationClient $client,
        private readonly string $driver,
        private readonly ?string $connection,
    ) {
    }

    public function send(Message $message): SendResult
    {
        $this->client->record(new RecordedNotification(
            driver: $this->driver,
            connection: $this->connection,
            destination: $this->destination,
            message: $message,
        ));

        return SendResult::success(200);
    }

    public function to(string $destination): static
    {
        $clone = clone $this;
        $clone->destination = $destination;

        return $clone;
    }

    public function capabilities(): ChannelCapabilities
    {
        return new TeamsCapabilities();
    }
}
