<?php

declare(strict_types=1);

namespace Bm\Notifications\Events;

use Bm\Notifications\Application\SendResult;
use Bm\Notifications\Domain\Message;
use Throwable;

/**
 * Dispatched when a channel fails to deliver a message. Fired regardless of the
 * throw-on-failure setting, so metrics/alerting can always observe failures.
 */
final readonly class NotificationFailed
{
    public function __construct(
        public string $channel,
        public Message $message,
        public SendResult $result,
        public ?Throwable $exception = null,
    ) {
    }
}
