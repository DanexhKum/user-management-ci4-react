<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * The request body can't be read as a user payload (mapped to 400). Raised
 * before validation, so a client mistake never reaches CI4's error handler.
 */
final class InvalidRequestBodyException extends RuntimeException
{
    public static function malformedJson(): self
    {
        return new self('Invalid JSON body');
    }

    public static function notAnObject(): self
    {
        return new self('Request body must be a JSON object');
    }
}
