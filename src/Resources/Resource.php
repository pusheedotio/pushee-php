<?php

declare(strict_types=1);

namespace Pushee\Resources;

use Pushee\Http\Transport;
use Pushee\Page;

/**
 * Shared plumbing of the resource classes.
 *
 * @internal
 */
abstract class Resource
{
    /**
     * The newer endpoints (SMS, email, Live Activities) answer one object as `{"data": {...}}`;
     * their resources return the object itself.
     */
    protected const UNWRAPS_DATA = false;

    public function __construct(protected readonly Transport $transport) {}

    /**
     * Joins path segments, percent-encoding each one (`user/42` becomes `user%2F42`).
     */
    protected static function path(string ...$segments): string
    {
        return implode('/', array_map(static fn (string $segment): string => rawurlencode($segment), $segments));
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    protected function fetch(string $path, array $query = []): array
    {
        return $this->unwrap($this->transport->json('GET', $path, $query) ?? []);
    }

    /**
     * @param  array<string, string>  $headers
     * @return array<string, mixed>
     */
    protected function send(string $method, string $path, mixed $body = null, array $headers = []): array
    {
        return $this->unwrap($this->transport->json($method, $path, [], $body, $headers) ?? []);
    }

    /**
     * @param  array<string, mixed>  $response
     * @return array<string, mixed>
     */
    private function unwrap(array $response): array
    {
        if (static::UNWRAPS_DATA && count($response) === 1 && is_array($response['data'] ?? null) && ! array_is_list($response['data'])) {
            return $response['data'];
        }

        return $response;
    }

    /**
     * A cursor list: `limit` and `cursor` go into the query with the filters.
     *
     * @param  array<string, mixed>  $query
     */
    protected function page(string $path, array $query): Page
    {
        $fetch = function (string $cursor) use ($path, $query): Page {
            return $this->page($path, ['cursor' => $cursor] + $query);
        };

        return Page::fromResponse($this->transport->json('GET', $path, $query), $fetch);
    }

    /**
     * The `Idempotency-Key` header: the caller's key, or a random one so that the SDK's own retries
     * of this call can never create a second notification.
     *
     * @return array<string, string>
     */
    protected static function idempotency(?string $key): array
    {
        return ['Idempotency-Key' => $key ?? self::uuid()];
    }

    private static function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr(ord($bytes[6]) & 0x0F | 0x40);
        $bytes[8] = chr(ord($bytes[8]) & 0x3F | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    /**
     * An empty JSON object for bodies that must be `{}` rather than `[]`.
     *
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>|\stdClass
     */
    protected static function object(array $body): array|\stdClass
    {
        return $body === [] ? new \stdClass : $body;
    }
}
