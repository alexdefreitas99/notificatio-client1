<?php

declare(strict_types=1);

namespace Bm\Notifications\Testing;

use Bm\Notifications\Domain\Message;

/**
 * A message captured by {@see FakeNotificationClient} instead of being sent.
 */
final readonly class RecordedNotification
{
    public function __construct(
        public string $driver,
        public ?string $connection,
        public ?string $destination,
        public Message $message,
    ) {
    }
}
