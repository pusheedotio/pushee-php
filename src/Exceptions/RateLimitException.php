<?php

declare(strict_types=1);

namespace Pushee\Exceptions;

/**
 * A rate limit is used up (429) and the SDK's retries did not get through (or `Retry-After` was
 * longer than `maxRetryDelay`). `retryAfter` is the wait in seconds Pushee asked for, if any.
 */
class RateLimitException extends ApiException
{
    /**
     * @param  array<string, list<string>>  $errors
     * @param  array<string, array<string>>  $headers
     */
    public function __construct(
        string $message,
        int $status,
        ?string $errorCode = null,
        array $errors = [],
        mixed $body = null,
        array $headers = [],
        public readonly ?int $retryAfter = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $status, $errorCode, $errors, $body, $headers, $previous);
    }

    /**
     * `Retry-After` as seconds: delta seconds or an HTTP date; null when absent or unreadable.
     */
    public static function parseRetryAfter(string $value, ?int $now = null): ?int
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (ctype_digit($value)) {
            return (int) $value;
        }

        $time = strtotime($value);

        return $time === false ? null : max(0, $time - ($now ?? time()));
    }
}
