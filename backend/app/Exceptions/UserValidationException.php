<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Carries field-level errors so the HTTP layer can return them as a 422
 * without knowing how validation works.
 */
final class UserValidationException extends RuntimeException
{
    /**
     * @param array<string, string> $errors field name => message
     */
    public function __construct(private readonly array $errors)
    {
        parent::__construct('The given user data is invalid.');
    }

    /**
     * @return array<string, string>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
