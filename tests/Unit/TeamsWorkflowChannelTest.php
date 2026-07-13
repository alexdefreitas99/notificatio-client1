<?php

declare(strict_types=1);

use Bm\Notifications\Channels\Teams\AdaptiveCardBuilder;
use Bm\Notifications\Channels\Teams\TeamsWorkflowChannel;
use Bm\Notifications\Domain\Message;
use Bm\Notifications\Events\NotificationFailed;
use Bm\Notifications\Events\NotificationSent;
use Bm\Notifications\Exceptions\InvalidMessageException;
use Bm\Notifications\Exceptions\TransportException;
use Bm\Notifications\Http\TransportOptions;
use Bm\Notifications\Http\TransportResponse;
use Bm\Notifications\Tests\Support\RecordingHttpTransport;
use Illuminate\Events\Dispatcher;
use Psr\Log\NullLogger;

function makeChannel(
    RecordingHttpTransport $transport,
    Dispatcher $events,
    bool $throwOnFailure = true,
    string $webhook = 'https://example.com/webhook',
): TeamsWorkflowChannel {
    return new TeamsWorkflowChannel(
        transport: $transport,
        renderer: new AdaptiveCardBuilder(),
        options: new TransportOptions(),
        logger: new NullLogger(),
        events: $events,
        webhook: $webhook,
        throwOnFailure: $throwOnFailure,
    );
}

it('renders and posts the message payload to the webhook', function (): void {
    $transport = new RecordingHttpTransport();
    $channel = makeChannel($transport, new Dispatcher());

    $result = $channel->send(Message::make()->title('Hello')->success());

    expect($result->successful)->toBeTrue()
        ->and($result->status)->toBe(200)
        ->and($transport->url)->toBe('https://example.com/webhook')
        ->and($transport->payload['attachments'][0]['contentType'])
        ->toBe('application/vnd.microsoft.card.adaptive');
});

it('dispatches NotificationSent on success', function (): void {
    $events = new Dispatcher();
    $sent = [];
    $events->listen(NotificationSent::class, function (NotificationSent $event) use (&$sent): void {
        $sent[] = $event;
    });

    makeChannel(new RecordingHttpTransport(), $events)->send(Message::make()->title('Hi'));

    expect($sent)->toHaveCount(1)
        ->and($sent[0]->channel)->toBe('teams');
});

it('throws for an empty message', function (): void {
    $channel = makeChannel(new RecordingHttpTransport(), new Dispatcher());

    expect(fn () => $channel->send(Message::make()))
        ->toThrow(InvalidMessageException::class);
});

it('throws when no webhook is configured', function (): void {
    $channel = makeChannel(new RecordingHttpTransport(), new Dispatcher(), webhook: '');

    expect(fn () => $channel->send(Message::make()->title('Hi')))
        ->toThrow(InvalidMessageException::class);
});

it('throws a TransportException on failure by default and dispatches NotificationFailed', function (): void {
    $events = new Dispatcher();
    $failed = [];
    $events->listen(NotificationFailed::class, function (NotificationFailed $event) use (&$failed): void {
        $failed[] = $event;
    });

    $transport = new RecordingHttpTransport(new TransportResponse(500, false));
    $channel = makeChannel($transport, $events);

    expect(fn () => $channel->send(Message::make()->title('Hi')))
        ->toThrow(TransportException::class);

    expect($failed)->toHaveCount(1)
        ->and($failed[0]->result->failed())->toBeTrue();
});

it('returns a failed result instead of throwing when throw_on_failure is disabled', function (): void {
    $transport = new RecordingHttpTransport(new TransportResponse(500, false));
    $channel = makeChannel($transport, new Dispatcher(), throwOnFailure: false);

    $result = $channel->send(Message::make()->title('Hi'));

    expect($result->failed())->toBeTrue()
        ->and($result->status)->toBe(500);
});

it('overrides the destination with to() without mutating the original', function (): void {
    $transport = new RecordingHttpTransport();
    $channel = makeChannel($transport, new Dispatcher());

    $channel->to('https://override.example.com')->send(Message::make()->title('Hi'));

    expect($transport->url)->toBe('https://override.example.com');
});
