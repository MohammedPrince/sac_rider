<?php

namespace App\Support\Strava;

use RuntimeException;

/**
 * A failed Strava call. The message holds only Strava's own error text (never a token or a request body),
 * so it is safe to report.
 */
class StravaException extends RuntimeException
{
    /** The token was refused: the rider removed the club app on Strava, or the token was revoked. */
    public const UNAUTHORIZED = 'unauthorized';

    /** Strava down, rate limited (429), or unreachable. Try again later. */
    public const UNAVAILABLE = 'unavailable';

    /** Strava refused the request itself (bad file, bad data). Trying again will not help. */
    public const REJECTED = 'rejected';

    /** @param array<int, array{resource?: string, field?: string, code?: string}> $errors Strava's Fault "errors" */
    public function __construct(
        public readonly string $kind,
        string $message = '',
        public readonly ?int $status = null,
        public readonly array $errors = [],
    ) {
        parent::__construct($message);
    }

    /** Strava refused the club app's own credentials (client_id / client_secret), not the rider's token. */
    public function isAppCredentialProblem(): bool
    {
        foreach ($this->errors as $error) {
            if (($error['resource'] ?? '') === 'Application' || in_array($error['field'] ?? '', ['client_id', 'client_secret'], true)) {
                return true;
            }
        }

        return false;
    }
}
