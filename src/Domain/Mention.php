<?php

declare(strict_types=1);

namespace Bm\Notifications\Domain;

/**
 * An immutable mention/ping target.
 *
 * The domain simply records the intent to mention someone. Whether and how a
 * mention is rendered is a per-transport concern. Teams Workflows support for
 * mentions is currently limited, so the Teams channel treats this as best
 * effort / no-op until validated.
 */
final readonly class Mention
{
    public function __construct(
        public string $identifier,
        public ?string $name = null,
    ) {
    }
}
