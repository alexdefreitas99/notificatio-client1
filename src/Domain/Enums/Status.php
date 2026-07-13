<?php

declare(strict_types=1);

namespace Bm\Notifications\Domain\Enums;

/**
 * Transport-agnostic status/severity of a message.
 *
 * Channels are responsible for mapping this to their own visual language
 * (e.g. Adaptive Card colors). The domain never knows about those tokens.
 */
enum Status: string
{
    case None = 'none';
    case Success = 'success';
    case Warning = 'warning';
    case Danger = 'danger';
    case Info = 'info';

    public function label(): string
    {
        return match ($this) {
            self::None => '',
            self::Success => 'Success',
            self::Warning => 'Warning',
            self::Danger => 'Danger',
            self::Info => 'Info',
        };
    }
}
