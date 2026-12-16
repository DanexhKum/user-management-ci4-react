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
}
