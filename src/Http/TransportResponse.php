<?php

declare(strict_types=1);

namespace Bm\Notifications\Http;

/**
 * Immutable, framework-free view of a transport response.
 */
final readonly class TransportResponse
{
    public function __construct(
        public int $status,
        public bool $successful,
        public string $body = '',
    ) {
    }
}
