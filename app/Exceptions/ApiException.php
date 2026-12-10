<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * An expected API error with a machine `reason` the app can react to
 * (not_registered, incorrect_code, expired, not_approved, ...).
 * The message is already translated.
 */
class ApiException extends RuntimeException
{
    public function __construct(
        public readonly int $status,
        public readonly string $reason,
        string $message,
        public readonly array $errors = [],
    ) {
        parent::__construct($message);
    }

    /** reason + message from lang/{locale}/api.php: api.errors.{reason} */
    public static function make(int $status, string $reason, array $errors = []): self
    {
        return new self($status, $reason, __('api.errors.' . $reason), $errors);
    }
}
