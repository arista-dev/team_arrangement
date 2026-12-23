<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Error bisnis (lock dipegang orang lain, batch kosong, dst).
 * Otomatis dirender sebagai JSON {message} dengan HTTP status yang sesuai.
 */
class ArrangementException extends RuntimeException
{
    public function __construct(string $message, public int $status = 409)
    {
        parent::__construct($message);
    }

    public function render()
    {
        return response()->json(['message' => $this->getMessage()], $this->status);
    }
}
