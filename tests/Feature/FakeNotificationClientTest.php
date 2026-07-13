<?php

declare(strict_types=1);

use Bm\Notifications\Domain\Message;
use Bm\Notifications\Facades\NotificationClient;
use Bm\Notifications\Testing\FakeNotificationClient;
use Bm\Notifications\Testing\RecordedNotification;
use Illuminate\Support\Facades\Http;

it('records sends and exposes assertions without performing I/O', function (): void {
    Http::fake();
    $fake = NotificationClient::fake();

    NotificationClient::teams()->send(Message::make()->title('Hello'));

    expect($fake)->toBeInstanceOf(FakeNotificationClient::class);
    $fake->assertSent();
    $fake->assertSentTo('teams');
    $fake->assertSentCount(1);

    Http::assertNothingSent();
});

it('supports filtering assertions by message content', function (): void {
    $fake = NotificationClient::fake();

    NotificationClient::teams()->send(Message::make()->title('Deployment completed'));

    $fake->assertSent(fn (RecordedNotification $n): bool => $n->message->title === 'Deployment completed');
    $fake->assertSentTo('teams', fn (RecordedNotification $n): bool => $n->message->title === 'Deployment completed');
});

it('asserts nothing was sent', function (): void {
    $fake = NotificationClient::fake();

    $fake->assertNothingSent();
});

it('records the connection and destination override', function (): void {
    $fake = NotificationClient::fake();

    NotificationClient::teams('alerts')->to('https://override.example.com')->send(Message::make()->title('Hi'));

    $fake->assertSent(function (RecordedNotification $n): bool {
        return $n->connection === 'alerts'
            && $n->destination === 'https://override.example.com';
    });
});
