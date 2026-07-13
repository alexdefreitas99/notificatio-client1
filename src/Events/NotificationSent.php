<?php

declare(strict_types=1);

namespace Bm\Notifications\Events;

use Bm\Notifications\Application\SendResult;
use Bm\Notifications\Domain\Message;

/**
 * Dispatched after a message is successfully delivered by a channel.
 */
final readonly class NotificationSent
{
    public function __construct(
        public string $channel,
        public Message $message,
        public SendResult $result,
    ) {
    }
}
