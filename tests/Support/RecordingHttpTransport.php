<?php

declare(strict_types=1);

namespace Bm\Notifications\Tests\Support;

use Bm\Notifications\Contracts\HttpTransport;
use Bm\Notifications\Exceptions\TransportException;
use Bm\Notifications\Http\TransportOptions;
use Bm\Notifications\Http\TransportResponse;

/**
 * Test double for the HTTP port: records the last request and returns a
 * pre-configured response (or throws), so channel behaviour can be asserted
 * without any real network I/O.
 */
final class RecordingHttpTransport implements HttpTransport
{
    public ?string $url = null;

    /** @var array<string, mixed>|null */
    public ?array $payload = null;

    public ?TransportOptions $options = null;

    public int $calls = 0;

    public function __construct(
        private readonly TransportResponse $response = new TransportResponse(200, true),
        private readonly ?TransportException $throw = null,
    ) {
    }

    public function post(string $url, array $payload, TransportOptions $options): TransportResponse
    {
        $this->calls++;
        $this->url = $url;
        $this->payload = $payload;
        $this->options = $options;

        if ($this->throw !== null) {
            throw $this->throw;
        }

        return $this->response;
    }
}
