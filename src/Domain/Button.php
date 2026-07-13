<?php

declare(strict_types=1);

namespace Bm\Notifications\Domain;

/**
 * An immutable "open URL" action.
 *
 * Only URL actions are modeled today. Submit/execute style actions can be
 * introduced later as separate value objects without touching this one.
 */
final readonly class Button
{
    public function __construct(
        public string $label,
        public string $url,
    ) {
    }
}
