<?php

namespace App\Exceptions;

use RuntimeException;

class BusinessConflictException extends RuntimeException
{
    public function __construct(string $message = 'Operasi ditolak karena konflik dependensi bisnis.')
    {
        parent::__construct($message, 409);
    }
}
