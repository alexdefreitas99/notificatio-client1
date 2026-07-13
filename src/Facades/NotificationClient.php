<?php

declare(strict_types=1);

namespace Bm\Notifications\Facades;

use Bm\Notifications\Contracts\NotificationChannel;
use Bm\Notifications\Contracts\NotificationClientInterface;
use Bm\Notifications\Testing\FakeNotificationClient;
use Illuminate\Support\Facades\Facade;

/**
 * @method static NotificationChannel driver(?string $name = null, ?string $connection = null)
 * @method static NotificationChannel teams(?string $connection = null)
 * @method static void extend(string $driver, callable $factory)
 *
 * @see \Bm\Notifications\Application\NotificationClient
 */
final class NotificationClient extends Facade
{
    /**
     * Swap the real client for an in-memory fake and return it for assertions.
     */
    public static function fake(): FakeNotificationClient
    {
        static::swap($fake = new FakeNotificationClient());

        return $fake;
    }

    protected static function getFacadeAccessor(): string
    {
        return NotificationClientInterface::class;
    }
}
