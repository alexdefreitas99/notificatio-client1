<?php

declare(strict_types=1);

namespace Bm\Notifications\Contracts;

use Bm\Notifications\Exceptions\ChannelNotFoundException;

/**
 * The public entry point applications depend on.
 *
 * Resolves configured transports by name. `teams()` is discoverable sugar over
 * the generic `driver()` resolver; additional sugar can be added without
 * breaking this contract.
 */
interface NotificationClientInterface
{
    /**
     * Resolve a configured driver (defaults to the configured default driver),
     * optionally selecting a named connection.
     *
     * @throws ChannelNotFoundException
     */
    public function driver(?string $name = null, ?string $connection = null): NotificationChannel;

    /**
     * Convenience resolver for the Microsoft Teams transport.
     *
     * @throws ChannelNotFoundException
     */
    public function teams(?string $connection = null): NotificationChannel;

    /**
     * Register a custom channel factory for a driver type, e.g. "slack".
     *
     * @param  callable(array<string, mixed> $connection, array<string, mixed> $driver): NotificationChannel  $factory
     */
    public function extend(string $driver, callable $factory): void;
}
