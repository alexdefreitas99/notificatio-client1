<?php

declare(strict_types=1);

namespace Bm\Notifications\Channels\Teams;

use Bm\Notifications\Application\SendResult;
use Bm\Notifications\Contracts\ChannelCapabilities;
use Bm\Notifications\Contracts\HttpTransport;
use Bm\Notifications\Contracts\NotificationChannel;
use Bm\Notifications\Contracts\PayloadRenderer;
use Bm\Notifications\Domain\Message;
use Bm\Notifications\Events\NotificationFailed;
use Bm\Notifications\Events\NotificationSent;
use Bm\Notifications\Exceptions\InvalidMessageException;
use Bm\Notifications\Exceptions\TransportException;
use Bm\Notifications\Http\TransportOptions;
use Illuminate\Contracts\Events\Dispatcher;
use Psr\Log\LoggerInterface;

/**
 * Delivers messages to a Microsoft Teams channel via a Power Automate
 * (Workflows) webhook, rendering them as Adaptive Cards.
 *
 * Orchestration only: it validates, delegates rendering to a {@see PayloadRenderer}
 * and delivery to an {@see HttpTransport}, then records the outcome. It contains
 * no Adaptive Card knowledge and no HTTP mechanics of its own.
 */
final class TeamsWorkflowChannel implements NotificationChannel
{
    public const string NAME = 'teams';

    private string $webhook;

    public function __construct(
        private readonly HttpTransport $transport,
        private readonly PayloadRenderer $renderer,
        private readonly TransportOptions $options,
        private readonly LoggerInterface $logger,
        private readonly Dispatcher $events,
        string $webhook,
        private readonly bool $throwOnFailure = true,
    ) {
        $this->webhook = $webhook;
    }

    public function send(Message $message): SendResult
    {
        $this->validate($message);

        $payload = $this->renderer->render($message);

        try {
            $response = $this->transport->post($this->webhook, $payload, $this->options);
        } catch (TransportException $exception) {
            return $this->fail($message, SendResult::failure(null, $exception->getMessage()), $exception);
        }

        if (! $response->successful) {
            return $this->fail(
                $message,
                SendResult::failure($response->status, "HTTP {$response->status}"),
                TransportException::unexpectedStatus(self::NAME, $response->status),
            );
        }

        $result = SendResult::success($response->status);
        $this->events->dispatch(new NotificationSent(self::NAME, $message, $result));

        return $result;
    }

    public function to(string $destination): static
    {
        $clone = clone $this;
        $clone->webhook = $destination;

        return $clone;
    }

    public function capabilities(): ChannelCapabilities
    {
        return new TeamsCapabilities();
    }

    private function validate(Message $message): void
    {
        if ($this->webhook === '') {
            throw InvalidMessageException::missingDestination(self::NAME);
        }

        if (! $message->hasContent()) {
            throw InvalidMessageException::empty();
        }
    }

    private function fail(Message $message, SendResult $result, TransportException $exception): SendResult
    {
        // Never log the webhook URL: it is a bearer credential.
        $this->logger->error('Notification delivery failed.', [
            'channel' => self::NAME,
            'status' => $result->status,
            'error' => $result->error,
        ]);

        $this->events->dispatch(new NotificationFailed(self::NAME, $message, $result, $exception));

        if ($this->throwOnFailure) {
            throw $exception;
        }

        return $result;
    }
}
