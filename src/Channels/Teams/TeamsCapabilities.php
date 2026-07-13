<?php

declare(strict_types=1);

namespace Bm\Notifications\Channels\Teams;

use Bm\Notifications\Contracts\ChannelCapabilities;

/**
 * What Microsoft Teams Workflows (Adaptive Cards) can represent.
 *
 * Mentions are reported as unsupported: Teams Workflows mention support is
 * currently limited/unreliable, so the channel treats mentions as best effort.
 */
final class TeamsCapabilities implements ChannelCapabilities
{
    public function supportsMarkdown(): bool
    {
        return true;
    }

    public function supportsFacts(): bool
    {
        return true;
    }

    public function supportsSections(): bool
    {
        return true;
    }

    public function supportsButtons(): bool
    {
        return true;
    }

    public function supportsMentions(): bool
    {
        return false;
    }
}
