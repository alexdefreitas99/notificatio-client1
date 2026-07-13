<?php

declare(strict_types=1);

namespace Bm\Notifications\Contracts;

use Bm\Notifications\Exceptions\TransportException;
use Bm\Notifications\Http\TransportOptions;
use Bm\Notifications\Http\TransportResponse;

/**
 * Outbound HTTP port. The Laravel HTTP client is one adapter; tests provide
 * their own. Channels depend on this interface, never on a concrete client.
 */
interface HttpTransport
{
    /**
     * @param  array<string, mixed>  $payload
     *
     * @throws TransportException on connection failure / unrecoverable error.
     */
    public function post(string $url, array $payload, TransportOptions $options): TransportResponse;
}
