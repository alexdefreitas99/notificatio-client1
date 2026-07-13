<?php

declare(strict_types=1);

use Bm\Notifications\Application\SendResult;
use Bm\Notifications\Contracts\NotificationClientInterface;
use Bm\Notifications\Domain\Message;
use Bm\Notifications\Exceptions\ChannelNotFoundException;
use Bm\Notifications\Exceptions\TransportException;
use Illuminate\Support\Facades\Http;

function client(): NotificationClientInterface
{
    return app(NotificationClientInterface::class);
}

function deploymentMessage(): Message
{
    return Message::make()
        ->title('Deployment completed')
        ->subtitle('Orders API')
        ->success()
        ->text('Deployment completed successfully.')
        ->fact('Environment', 'Production')
        ->button('Open Pipeline', 'https://ci.example.com/42');
}

beforeEach(function (): void {
    config()->set('notifications.drivers.teams.connections.default.webhook', 'https://teams.example.com/hook');
});

it('sends a message end-to-end through the teams driver', function (): void {
    Http::fake(['*' => Http::response('', 200)]);

    $result = client()->teams()->send(deploymentMessage());

    expect($result)->toBeInstanceOf(SendResult::class)
        ->and($result->successful)->toBeTrue();

    Http::assertSent(function ($request): bool {
        return $request->url() === 'https://teams.example.com/hook'
            && $request['attachments'][0]['contentType'] === 'application/vnd.microsoft.card.adaptive';
    });
});

it('resolves named connections', function (): void {
    config()->set('notifications.drivers.teams.connections.alerts.webhook', 'https://teams.example.com/alerts');
    Http::fake(['*' => Http::response('', 200)]);

    client()->teams('alerts')->send(deploymentMessage());

    Http::assertSent(fn ($request): bool => $request->url() === 'https://teams.example.com/alerts');
});

it('throws when resolving an unknown driver', function (): void {
    expect(fn () => client()->driver('slack'))
        ->toThrow(ChannelNotFoundException::class);
});

it('skips delivery for a disabled driver', function (): void {
    config()->set('notifications.drivers.teams.enabled', false);
    Http::fake();

    $result = client()->teams()->send(deploymentMessage());

    expect($result->skipped)->toBeTrue()
        ->and($result->successful)->toBeTrue();

    Http::assertNothingSent();
});

it('retries transient failures then succeeds', function (): void {
    Http::fake([
        '*' => Http::sequence()
            ->push('', 503)
            ->push('', 200),
    ]);

    $result = client()->teams()->send(deploymentMessage());

    expect($result->successful)->toBeTrue();
    Http::assertSentCount(2);
});

it('throws a TransportException after exhausting retries', function (): void {
    config()->set('notifications.drivers.teams.connections.default.retries', 1);
    Http::fake(['*' => Http::response('', 500)]);

    expect(fn () => client()->teams()->send(deploymentMessage()))
        ->toThrow(TransportException::class);
});

it('returns a failed result when throw_on_failure is disabled', function (): void {
    config()->set('notifications.throw_on_failure', false);
    config()->set('notifications.drivers.teams.connections.default.retries', 0);
    Http::fake(['*' => Http::response('', 500)]);

    $result = client()->teams()->send(deploymentMessage());

    expect($result->failed())->toBeTrue()
        ->and($result->status)->toBe(500);
});

it('allows registering a custom driver via extend', function (): void {
    config()->set('notifications.drivers.slack', [
        'driver' => 'slack',
        'connections' => ['default' => ['webhook' => 'https://slack.example.com']],
    ]);

    $captured = null;
    client()->extend('slack', function (array $connection) use (&$captured) {
        return new class($connection['webhook']) implements \Bm\Notifications\Contracts\NotificationChannel {
            public function __construct(public string $webhook)
            {
            }

            public function send(Message $message): SendResult
            {
                return SendResult::success(201);
            }

            public function to(string $destination): static
            {
                return $this;
            }

            public function capabilities(): \Bm\Notifications\Contracts\ChannelCapabilities
            {
                return new \Bm\Notifications\Channels\Teams\TeamsCapabilities();
            }
        };
    });

    $result = client()->driver('slack')->send(deploymentMessage());

    expect($result->status)->toBe(201);
});
