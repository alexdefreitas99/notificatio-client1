<?php

declare(strict_types=1);

namespace Bm\Notifications\Channels;

use Bm\Notifications\Contracts\ChannelCapabilities;

/**
 * Capabilities for a disabled/no-op channel: it supports nothing.
 */
final class NullCapabilities implements ChannelCapabilities
{
    public function supportsMarkdown(): bool
    {
        return false;
    }

    public function supportsFacts(): bool
    {
        return false;
    }

    public function supportsSections(): bool
    {
        return false;
    }

    public function supportsButtons(): bool
    {
        return false;
    }

    public function supportsMentions(): bool
    {
        return false;
    }
}
