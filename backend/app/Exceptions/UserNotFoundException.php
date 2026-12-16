<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class UserNotFoundException extends RuntimeException
{
    public static function forId(int $id): self
    {
        return new self("User {$id} not found.");
    }

    /**
     * For a URL segment that is not a canonical id: it can't name any user.
     */
    public static function forInvalidId(string $id): self
    {
        return new self("No user can have the id \"{$id}\".");
    }
}
