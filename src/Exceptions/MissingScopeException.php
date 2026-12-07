<?php

declare(strict_types=1);

namespace Pushee\Exceptions;

/**
 * The REST key does not hold the scope this call needs (403). `requiredScope` names it, for
 * example `notifications:write`: create a key with that scope in the dashboard.
 */
class MissingScopeException extends PermissionDeniedException
{
    /**
     * @param  array<string, list<string>>  $errors
     * @param  array<string, array<string>>  $headers
     */
    public function __construct(
        string $message,
        int $status,
        public readonly string $requiredScope,
        ?string $errorCode = null,
        array $errors = [],
        mixed $body = null,
        array $headers = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $status, $errorCode, $errors, $body, $headers, $previous);
    }
}
