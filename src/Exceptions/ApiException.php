<?php

declare(strict_types=1);

namespace Pushee\Exceptions;

use Psr\Http\Message\ResponseInterface;

/**
 * Pushee answered with an error status. The subclasses name the common cases; `code` is the
 * machine-readable `code` of the body when there is one (`push_limit_reached`, `already_decided`, ...).
 */
class ApiException extends \RuntimeException implements PusheeException
{
    /**
     * @param  array<string, list<string>>  $errors
     * @param  array<string, array<string>>  $headers
     */
    public function __construct(
        string $message,
        public readonly int $status,
        public readonly ?string $errorCode = null,
        public readonly array $errors = [],
        public readonly mixed $body = null,
        public readonly array $headers = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $status, $previous);
    }

    /**
     * The exception class for a response: `ValidationException` for a 422 and so on.
     */
    public static function fromResponse(ResponseInterface $response): self
    {
        $status = $response->getStatusCode();
        $raw = (string) $response->getBody();
        $body = json_decode($raw, true);
        $json = is_array($body) ? $body : null;

        $message = is_string($json['message'] ?? null) && $json['message'] !== '' ? $json['message'] : 'HTTP '.$status;
        $code = is_string($json['code'] ?? null) ? $json['code'] : null;
        $errors = [];

        if (is_array($json['errors'] ?? null)) {
            foreach ($json['errors'] as $field => $messages) {
                $errors[(string) $field] = array_values(array_map('strval', (array) $messages));
            }
        }

        $headers = $response->getHeaders();
        $payload = $json ?? ($raw === '' ? null : $raw);

        return match (true) {
            $status === 401 => new AuthenticationException($message, $status, $code, $errors, $payload, $headers),
            $status === 402 => new QuotaExceededException($message, $status, $code, $errors, $payload, $headers),
            $status === 403 && is_string($json['required_scope'] ?? null) => new MissingScopeException($message, $status, $json['required_scope'], $code, $errors, $payload, $headers),
            $status === 403 => new PermissionDeniedException($message, $status, $code, $errors, $payload, $headers),
            $status === 404 => new NotFoundException($message, $status, $code, $errors, $payload, $headers),
            $status === 409 => new ConflictException($message, $status, $code, $errors, $payload, $headers),
            $status === 422 => new ValidationException($message, $status, $code, $errors, $payload, $headers),
            $status === 429 => new RateLimitException($message, $status, $code, $errors, $payload, $headers, RateLimitException::parseRetryAfter($response->getHeaderLine('Retry-After'))),
            $status >= 500 => new ServerException($message, $status, $code, $errors, $payload, $headers),
            default => new self($message, $status, $code, $errors, $payload, $headers),
        };
    }
}
