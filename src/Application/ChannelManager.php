<?php

declare(strict_types=1);

namespace Bm\Notifications\Application;

use Bm\Notifications\Channels\NullChannel;
use Bm\Notifications\Channels\Teams\AdaptiveCardBuilder;
use Bm\Notifications\Channels\Teams\TeamsWorkflowChannel;
use Bm\Notifications\Contracts\HttpTransport;
use Bm\Notifications\Contracts\NotificationChannel;
use Bm\Notifications\Exceptions\ChannelNotFoundException;
use Bm\Notifications\Http\TransportOptions;
use Illuminate\Contracts\Events\Dispatcher;
use Psr\Log\LoggerInterface;

/**
 * Resolves configured drivers to concrete {@see NotificationChannel} instances.
 *
 * Follows the Manager pattern: built-in driver *types* register factories, and
 * applications add their own via {@see extend()} without touching the package.
 * Resolved channels are memoized per driver+connection.
 */
final class ChannelManager
{
    /**
     * @var array<string, callable(array<string, mixed> $connection, array<string, mixed> $driver): NotificationChannel>
     */
    private array $factories = [];

    /**
     * @var array<string, NotificationChannel>
     */
    private array $resolved = [];

    /**
     * @param  array<string, mixed>  $config  The package config ("notifications").
     */
    public function __construct(
        private readonly array $config,
        private readonly HttpTransport $transport,
        private readonly LoggerInterface $logger,
        private readonly Dispatcher $events,
    ) {
        $this->registerDefaultFactories();
    }

    /**
     * @param  callable(array<string, mixed> $connection, array<string, mixed> $driver): NotificationChannel  $factory
     */
    public function extend(string $driverType, callable $factory): void
    {
        $this->factories[$driverType] = $factory;
        $this->resolved = [];
    }

    public function channel(string $name, ?string $connection = null): NotificationChannel
    {
        $connection ??= 'default';
        $key = "{$name}:{$connection}";

        return $this->resolved[$key] ??= $this->resolve($name, $connection);
    }

    private function resolve(string $name, string $connection): NotificationChannel
    {
        $drivers = is_array($this->config['drivers'] ?? null) ? $this->config['drivers'] : [];

        $driverConfig = $drivers[$name] ?? null;

        if (! is_array($driverConfig)) {
            throw ChannelNotFoundException::driver($name);
        }

        if (($driverConfig['enabled'] ?? true) === false) {
            return new NullChannel($name);
        }

        $type = is_string($driverConfig['driver'] ?? null) ? $driverConfig['driver'] : $name;

        $factory = $this->factories[$type] ?? throw ChannelNotFoundException::driverType($type);

        $connections = is_array($driverConfig['connections'] ?? null) ? $driverConfig['connections'] : [];

        $connectionConfig = $connections[$connection] ?? null;

        if (! is_array($connectionConfig)) {
            throw ChannelNotFoundException::connection($name, $connection);
        }

        /** @var array<string, mixed> $connectionConfig */
        /** @var array<string, mixed> $driverConfig */
        return $factory($connectionConfig, $driverConfig);
    }

    private function registerDefaultFactories(): void
    {
        $this->extend('teams-workflow', fn (array $connection): NotificationChannel => new TeamsWorkflowChannel(
            transport: $this->transport,
            renderer: new AdaptiveCardBuilder(),
            options: TransportOptions::fromConnection($connection),
            logger: $this->logger,
            events: $this->events,
            webhook: is_string($connection['webhook'] ?? null) ? $connection['webhook'] : '',
            throwOnFailure: (bool) ($this->config['throw_on_failure'] ?? true),
        ));
    }
}
