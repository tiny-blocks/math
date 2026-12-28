<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Exceptions;

use InvalidArgumentException;

/**
 * Raised when a decimal would be split into fewer than one part.
 */
final class PartsOutOfRange extends InvalidArgumentException implements MathFailure
{
    /**
     * Creates the failure for a number of parts below one.
     *
     * @param int $parts The rejected number of parts.
     * @return PartsOutOfRange The created failure.
     */
    public static function becausePartsAreBelowOne(int $parts): PartsOutOfRange
    {
        $template = 'Parts must be at least 1, got <%d>.';

        return new PartsOutOfRange(message: sprintf($template, $parts));
    }
}
