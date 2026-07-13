<?php

declare(strict_types=1);

namespace Bm\Notifications;

use Bm\Notifications\Application\ChannelManager;
use Bm\Notifications\Application\NotificationClient;
use Bm\Notifications\Contracts\HttpTransport;
use Bm\Notifications\Contracts\NotificationClientInterface;
use Bm\Notifications\Http\LaravelHttpTransport;
use Bm\Notifications\Http\RetryPolicy;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\ServiceProvider;
use Psr\Log\LoggerInterface;

final class NotificationsServiceProvider extends ServiceProvider
{
    private const string CONFIG_PATH = __DIR__.'/../config/notifications.php';

    public function register(): void
    {
        $this->mergeConfigFrom(self::CONFIG_PATH, 'notifications');

        $this->app->singleton(RetryPolicy::class, static fn (): RetryPolicy => new RetryPolicy());

        $this->app->singleton(HttpTransport::class, static fn (Application $app): HttpTransport => new LaravelHttpTransport(
            $app->make(Factory::class),
            $app->make(RetryPolicy::class),
        ));

        $this->app->singleton(ChannelManager::class, static function (Application $app): ChannelManager {
            /** @var Repository $config */
            $config = $app->make('config');

            /** @var array<string, mixed> $notifications */
            $notifications = $config->get('notifications', []);

            return new ChannelManager(
                config: $notifications,
                transport: $app->make(HttpTransport::class),
                logger: self::resolveLogger($app, $notifications),
                events: $app->make(Dispatcher::class),
            );
        });

        $this->app->singleton(NotificationClientInterface::class, static function (Application $app): NotificationClientInterface {
            /** @var Repository $config */
            $config = $app->make('config');

            $default = $config->get('notifications.default', 'teams');

            return new NotificationClient(
                manager: $app->make(ChannelManager::class),
                default: is_string($default) ? $default : 'teams',
            );
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                self::CONFIG_PATH => $this->app->configPath('notifications.php'),
            ], 'notifications-config');
        }
    }

    /**
     * @param  array<string, mixed>  $notifications
     */
    private static function resolveLogger(Application $app, array $notifications): LoggerInterface
    {
        /** @var \Illuminate\Log\LogManager $logs */
        $logs = $app->make('log');

        $channel = $notifications['log_channel'] ?? null;

        return is_string($channel) && $channel !== ''
            ? $logs->channel($channel)
            : $logs->channel();
    }
}
