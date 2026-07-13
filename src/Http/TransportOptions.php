<?php

declare(strict_types=1);

namespace Bm\Notifications\Http;

/**
 * Immutable per-request transport tuning derived from connection config.
 *
 * `retries` is the number of *additional* attempts after the first, so
 * `retries: 3` performs up to 4 total attempts.
 */
final readonly class TransportOptions
{
    /**
     * @param  array<string, string>  $headers
     */
    public function __construct(
        public float $timeout = 10.0,
        public int $retries = 3,
        public int $retryDelayMs = 200,
        public bool $verify = true,
        public array $headers = [],
    ) {
    }

    /**
     * @param  array<string, mixed>  $connection
     */
    public static function fromConnection(array $connection): self
    {
        return new self(
            timeout: self::numericOr($connection['timeout'] ?? null, 10.0),
            retries: (int) self::numericOr($connection['retries'] ?? null, 3.0),
            retryDelayMs: (int) self::numericOr($connection['retry_delay'] ?? null, 200.0),
            verify: (bool) ($connection['verify'] ?? true),
            headers: self::stringMap($connection['headers'] ?? null),
        );
    }

    private static function numericOr(mixed $value, float $default): float
    {
        return is_numeric($value) ? (float) $value : $default;
    }

    /**
     * @return array<string, string>
     */
    private static function stringMap(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $map = [];

        foreach ($value as $key => $item) {
            if (is_string($key) && is_string($item)) {
                $map[$key] = $item;
            }
        }

        return $map;
    }

    public function totalAttempts(): int
    {
        return max(1, $this->retries + 1);
    }
}
