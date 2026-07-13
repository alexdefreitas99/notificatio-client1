<?php

declare(strict_types=1);

namespace Bm\Notifications\Application;

use Bm\Notifications\Contracts\NotificationChannel;
use Bm\Notifications\Contracts\NotificationClientInterface;

/**
 * Default {@see NotificationClientInterface} implementation.
 *
 * A thin façade over {@see ChannelManager}: it holds no transport logic, it
 * only resolves the right channel. This keeps the public entry point small and
 * makes the manager independently testable.
 */
final readonly class NotificationClient implements NotificationClientInterface
{
    public function __construct(
        private ChannelManager $manager,
        private string $default,
    ) {
    }

    public function driver(?string $name = null, ?string $connection = null): NotificationChannel
    {
        return $this->manager->channel($name ?? $this->default, $connection);
    }

    public function teams(?string $connection = null): NotificationChannel
    {
        return $this->manager->channel('teams', $connection);
    }

    public function extend(string $driver, callable $factory): void
    {
        $this->manager->extend($driver, $factory);
    }
}
