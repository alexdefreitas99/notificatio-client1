<?php

declare(strict_types=1);

namespace Bm\Notifications\Exceptions;

/**
 * Thrown when a requested driver, driver type or connection is not configured.
 */
final class ChannelNotFoundException extends NotificationException
{
    public static function driver(string $name): self
    {
        return new self("Notification driver [{$name}] is not configured.");
    }

    public static function driverType(string $type): self
    {
        return new self("Notification driver type [{$type}] has no registered factory. Did you forget to extend()?");
    }

    public static function connection(string $driver, string $connection): self
    {
        return new self("Connection [{$connection}] is not configured for driver [{$driver}].");
    }
}
