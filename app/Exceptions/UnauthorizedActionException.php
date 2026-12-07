<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class UnauthorizedActionException extends RuntimeException
{
    public function __construct(
        string $message = 'You are not authorized to perform this action.',
        public readonly string $errorCode = 'UNAUTHORIZED_ACTION',
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 403, $previous);
    }
}
