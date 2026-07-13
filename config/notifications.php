<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default Driver
    |--------------------------------------------------------------------------
    |
    | The driver used when NotificationClient::driver() is called without an
    | explicit name. Must reference a key under "drivers" below.
    |
    */

    'default' => env('NOTIFICATIONS_DEFAULT', 'teams'),

    /*
    |--------------------------------------------------------------------------
    | Throw On Failure
    |--------------------------------------------------------------------------
    |
    | When true, delivery failures throw a TransportException. When false, a
    | failed SendResult is returned instead and the failure is logged, so a
    | broken webhook never interrupts business flows. A NotificationFailed
    | event is dispatched either way.
    |
    */

    'throw_on_failure' => (bool) env('NOTIFICATIONS_THROW', true),

    /*
    |--------------------------------------------------------------------------
    | Log Channel
    |--------------------------------------------------------------------------
    |
    | The Laravel log channel used for delivery failures. Null uses the
    | application default channel. Webhook URLs are never logged.
    |
    */

    'log_channel' => env('NOTIFICATIONS_LOG_CHANNEL'),

    /*
    |--------------------------------------------------------------------------
    | Drivers
    |--------------------------------------------------------------------------
    |
    | Each driver maps to a driver *type* (its factory) and one or more named
    | connections. Add more connections to target multiple destinations, e.g.
    | teams()->... vs teams('alerts')->...
    |
    */

    'drivers' => [

        'teams' => [
            'driver' => 'teams-workflow',
            'enabled' => (bool) env('TEAMS_ENABLED', true),

            'connections' => [
                'default' => [
                    'webhook' => env('TEAMS_WEBHOOK_URL'),
                    'timeout' => (int) env('TEAMS_TIMEOUT', 10),
                    'retries' => (int) env('TEAMS_RETRIES', 3),
                    'retry_delay' => (int) env('TEAMS_RETRY_DELAY', 200),
                    'verify' => (bool) env('TEAMS_VERIFY_TLS', true),
                    'headers' => [],
                ],

                // 'alerts' => [
                //     'webhook' => env('TEAMS_ALERTS_WEBHOOK_URL'),
                //     'timeout' => 10,
                //     'retries' => 3,
                //     'retry_delay' => 200,
                // ],
            ],
        ],

    ],

];
