<?php

declare(strict_types=1);

namespace Bm\Notifications\Domain;

/**
 * An immutable key/value pair displayed as structured metadata.
 */
final readonly class Fact
{
    public function __construct(
        public string $name,
        public string $value,
    ) {
    }
}
