# bm/notifications-client

A transport-agnostic notification client for Laravel 12 microservices.

Application code builds a **transport-agnostic `Message`** through a fluent,
immutable builder. Channels translate that message into a transport-specific
payload and deliver it. The first transport is **Microsoft Teams Workflows**
(Power Automate webhook + Adaptive Cards) — but the package is *not* a Teams
package: Slack, Discord, Google Chat, Email, SMS and custom webhooks can be
added later without changing the public API.

> Your application never generates Adaptive Card JSON. It never sees a Microsoft
> payload structure. It builds a `Message`; the package does the rest.

## Requirements

- PHP `^8.4`
- Laravel `^12.0`

## Installation

```bash
composer require bm/notifications-client
```

The service provider and `NotificationClient` facade are auto-discovered.
Publish the config:

```bash
php artisan vendor:publish --tag=notifications-config
```

Set your Teams Workflows webhook:

```dotenv
TEAMS_WEBHOOK_URL="https://prod-00.westeurope.logic.azure.com:443/workflows/..."
```

## Usage

```php
use Bm\Notifications\Domain\Message;
use Bm\Notifications\Facades\NotificationClient;

$message = Message::make()
    ->title('Deployment completed')
    ->subtitle('Orders API')
    ->success()
    ->text('Deployment completed successfully.')
    ->fact('Environment', 'Production')
    ->fact('Version', '2.4.1')
    ->environment('production')
    ->timestamp()
    ->button('Open Pipeline', $pipelineUrl);

NotificationClient::teams()->send($message);
```

Or via dependency injection (preferred in application code):

```php
use Bm\Notifications\Contracts\NotificationClientInterface;

public function __construct(
    private readonly NotificationClientInterface $notifications,
) {}

$this->notifications->teams()->send($message);
```

### Named connections

Target multiple Teams channels by defining connections in config and selecting
one at send time:

```php
$this->notifications->teams('alerts')->send($message);
// or an ad-hoc destination:
$this->notifications->teams()->to($webhookUrl)->send($message);
```

### The message builder

All builder methods return a **new** immutable `Message`, so a message can be
safely reused and sent to multiple channels.

| Method | Purpose |
| --- | --- |
| `title()` / `subtitle()` / `text()` / `footer()` | Header, secondary line, body, footer |
| `success()` / `warning()` / `danger()` / `info()` | Mutually-exclusive status (last wins) |
| `fact()` / `facts()` | Key/value facts (`facts()` accepts `['k' => 'v']`) |
| `button()` / `buttons()` | Open-URL actions |
| `section()` / `sections()` | Grouped blocks with their own text/facts/buttons |
| `markdown(bool)` | Toggle markdown interpretation where supported |
| `environment()` | Environment badge (prod/staging colour-coded) |
| `timestamp()` | Footer timestamp (defaults to now) |
| `metadata()` | Non-visual context (correlation/trace ids) |
| `mention()` | Best-effort mention (see limitations) |

### Result & error handling

`send()` returns an immutable `SendResult` (`successful`, `status`, `error`,
`skipped`). By default a delivery failure throws a `TransportException`. Set
`notifications.throw_on_failure` to `false` to receive a failed `SendResult`
instead — useful when a broken webhook must never interrupt a business flow. A
`NotificationSent` / `NotificationFailed` event is dispatched either way.

Retries use exponential backoff on connection errors and transient statuses
(429 + 5xx). Timeout, retries and retry delay are configured per connection.

## Testing

Swap the client for an in-memory fake and assert against it:

```php
use Bm\Notifications\Facades\NotificationClient;

$fake = NotificationClient::fake();

// ... exercise code that sends notifications ...

$fake->assertSentTo('teams', fn ($n) => $n->message->title === 'Deployment completed');
$fake->assertSentCount(1);
```

## Extending with a new transport

Implement `NotificationChannel`, then register a factory for its driver type:

```php
$this->notifications->extend('slack', function (array $connection, array $driver) {
    return new SlackChannel($connection['webhook'], /* ... */);
});
```

Add the driver to `config/notifications.php`:

```php
'slack' => [
    'driver' => 'slack',
    'enabled' => true,
    'connections' => [
        'default' => ['webhook' => env('SLACK_WEBHOOK_URL')],
    ],
],
```

## Architecture

- **Domain** (`src/Domain`) — framework-free: `Message`, `Section`, `Fact`,
  `Button`, `Mention`, `Status`. Immutable value objects.
- **Contracts** (`src/Contracts`) — ports: `NotificationChannel`,
  `PayloadRenderer`, `HttpTransport`, `ChannelCapabilities`,
  `NotificationClientInterface`.
- **Application** (`src/Application`) — `NotificationClient`, `ChannelManager`,
  `SendResult`.
- **Channels** (`src/Channels`) — transport adapters. `Teams\AdaptiveCardBuilder`
  is the only place that knows the Microsoft payload shape.
- **Http** (`src/Http`) — Laravel HTTP client adapter, retry policy, options.

## Limitations

- **Mentions**: Teams Workflows mention support is limited and unreliable. The
  `mention()` API is accepted but currently treated as best-effort (no-op) for
  Teams, and `TeamsCapabilities::supportsMentions()` returns `false`.

## Development

```bash
composer test      # Pest
composer analyse   # PHPStan (max)
composer format    # Pint (PSR-12)
```

## License

MIT.
