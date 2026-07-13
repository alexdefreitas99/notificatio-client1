<?php

declare(strict_types=1);

namespace Bm\Notifications\Contracts;

/**
 * Describes what a transport can represent, so builders/renderers can degrade
 * gracefully as new transports (Slack, SMS, ...) are added.
 */
interface ChannelCapabilities
{
    public function supportsMarkdown(): bool;

    public function supportsFacts(): bool;

    public function supportsSections(): bool;

    public function supportsButtons(): bool;

    public function supportsMentions(): bool;
}
