<?php

declare(strict_types=1);

namespace Bm\Notifications\Exceptions;

use RuntimeException;

/**
 * Base type for every exception thrown by the package, so consumers can catch
 * the whole hierarchy with a single catch block.
 */
class NotificationException extends RuntimeException
{
}
