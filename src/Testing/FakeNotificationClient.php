<?php

declare(strict_types=1);

namespace Bm\Notifications\Testing;

use Bm\Notifications\Contracts\NotificationChannel;
use Bm\Notifications\Contracts\NotificationClientInterface;
use PHPUnit\Framework\Assert;

/**
 * In-memory {@see NotificationClientInterface} for tests. Records every send and
 * exposes assertions, so consuming apps can verify notifications without I/O.
 *
 * Install it via `NotificationClient::fake()`.
 */
final class FakeNotificationClient implements NotificationClientInterface
{
    /**
     * @var list<RecordedNotification>
     */
    private array $sent = [];

    public function driver(?string $name = null, ?string $connection = null): NotificationChannel
    {
        return new FakeChannel($this, $name ?? 'default', $connection);
    }

    public function teams(?string $connection = null): NotificationChannel
    {
        return new FakeChannel($this, 'teams', $connection);
    }

    public function extend(string $driver, callable $factory): void
    {
        // No-op: the fake never resolves real channels.
    }

    public function record(RecordedNotification $notification): void
    {
        $this->sent[] = $notification;
    }

    /**
     * @return list<RecordedNotification>
     */
    public function sent(): array
    {
        return $this->sent;
    }

    /**
     * @param  (callable(RecordedNotification): bool)|null  $filter
     */
    public function assertSent(?callable $filter = null): void
    {
        Assert::assertNotEmpty(
            $this->matching($filter),
            'Expected a notification to have been sent, but none matched.',
        );
    }

    /**
     * @param  (callable(RecordedNotification): bool)|null  $filter
     */
    public function assertSentTo(string $driver, ?callable $filter = null): void
    {
        $matches = array_filter(
            $this->matching($filter),
            static fn (RecordedNotification $notification): bool => $notification->driver === $driver,
        );

        Assert::assertNotEmpty(
            $matches,
            "Expected a notification to have been sent to [{$driver}], but none matched.",
        );
    }

    public function assertNothingSent(): void
    {
        Assert::assertSame(
            [],
            $this->sent,
            'Expected no notifications to have been sent, but some were.',
        );
    }

    public function assertSentCount(int $expected): void
    {
        Assert::assertCount($expected, $this->sent);
    }

    /**
     * @param  (callable(RecordedNotification): bool)|null  $filter
     * @return list<RecordedNotification>
     */
    private function matching(?callable $filter): array
    {
        if ($filter === null) {
            return $this->sent;
        }

        return array_values(array_filter($this->sent, $filter));
    }
}
