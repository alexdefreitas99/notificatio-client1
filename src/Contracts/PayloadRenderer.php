<?php

declare(strict_types=1);

namespace Bm\Notifications\Contracts;

use Bm\Notifications\Domain\Message;

/**
 * Translates a transport-agnostic {@see Message} into a transport-specific
 * payload (e.g. an Adaptive Card envelope). This is the anti-corruption layer
 * that keeps Microsoft (or any vendor) payload structures out of the domain.
 */
interface PayloadRenderer
{
    /**
     * @return array<string, mixed>
     */
    public function render(Message $message): array;
}
