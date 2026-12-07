<?php

declare(strict_types=1);

namespace Pushee\Http;

use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Pushee\Exceptions\ApiException;
use Pushee\Exceptions\ConnectionException;
use Pushee\Exceptions\RateLimitException;
use Pushee\Pushee;

/**
 * Sends one API call: builds the PSR-7 request, retries it when that is safe and turns error
 * statuses into exceptions.
 *
 * Retries: a 429 is always retried (the request was not processed); a 5xx or a network error only
 * when the request can be repeated without side effects (GET, PUT, PATCH, DELETE, or a POST that
 * carries an `Idempotency-Key`). The wait is `Retry-After` when Pushee sends one, otherwise an
 * exponential backoff with jitter. A `Retry-After` longer than `maxRetryDelay` is not waited for.
 *
 * @internal
 */
final class Transport
{
    private const RETRY_STATUSES = [429, 500, 502, 503, 504];

    private const SAFE_METHODS = ['GET', 'PUT', 'PATCH', 'DELETE'];

    /** @var \Closure(float): void */
    private \Closure $sleep;

    /**
     * @param  null|callable(float): void  $sleep  seconds; replaceable in tests
     */
    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUrl,
        private readonly ClientInterface $client,
        private readonly RequestFactoryInterface $requestFactory,
        private readonly StreamFactoryInterface $streamFactory,
        private readonly int $maxRetries = 2,
        private readonly float $maxRetryDelay = 60.0,
        ?callable $sleep = null,
        private readonly string $userAgent = 'pushee-php/'.Pushee::VERSION,
    ) {
        $this->sleep = $sleep !== null
            ? \Closure::fromCallable($sleep)
            : static function (float $seconds): void {
                usleep((int) round($seconds * 1_000_000));
            };
    }

    public function baseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * Keeps the REST key out of var_dump and print_r.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return ['baseUrl' => $this->baseUrl, 'apiKey' => '***', 'maxRetries' => $this->maxRetries];
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, string>  $headers
     */
    public function request(string $method, string $path, array $query = [], mixed $body = null, array $headers = []): ResponseInterface
    {
        $method = strtoupper($method);
        $url = $this->baseUrl.'/'.ltrim($path, '/').self::queryString($query);
        $payload = $body === null ? null : json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
        $repeatable = in_array($method, self::SAFE_METHODS, true) || isset($headers['Idempotency-Key']);

        for ($attempt = 0; ; $attempt++) {
            $request = $this->requestFactory->createRequest($method, $url)
                ->withHeader('Authorization', 'Bearer '.$this->apiKey)
                ->withHeader('Accept', 'application/json')
                ->withHeader('User-Agent', $this->userAgent);

            foreach ($headers as $name => $value) {
                $request = $request->withHeader($name, $value);
            }

            if ($payload !== null) {
                $request = $request
                    ->withHeader('Content-Type', 'application/json')
                    ->withBody($this->streamFactory->createStream($payload));
            }

            try {
                $response = $this->client->sendRequest($request);
            } catch (NetworkExceptionInterface $e) {
                if ($repeatable && $attempt < $this->maxRetries) {
                    ($this->sleep)($this->backoff($attempt));

                    continue;
                }

                throw new ConnectionException('Could not reach Pushee: '.$e->getMessage(), 0, $e);
            } catch (ClientExceptionInterface $e) {
                throw new ConnectionException('The HTTP client failed: '.$e->getMessage(), 0, $e);
            }

            $status = $response->getStatusCode();

            if ($status < 400) {
                return $response;
            }

            if (in_array($status, self::RETRY_STATUSES, true) && $attempt < $this->maxRetries && ($status === 429 || $repeatable)) {
                $retryAfter = RateLimitException::parseRetryAfter($response->getHeaderLine('Retry-After'));

                if ($retryAfter === null || $retryAfter <= $this->maxRetryDelay) {
                    ($this->sleep)($retryAfter !== null ? (float) $retryAfter : $this->backoff($attempt));

                    continue;
                }
            }

            throw ApiException::fromResponse($response);
        }
    }

    /**
     * Sends a request and decodes its JSON body (null for an empty body such as a 204).
     *
     * @param  array<string, mixed>  $query
     * @param  array<string, string>  $headers
     * @return array<string, mixed>|null
     */
    public function json(string $method, string $path, array $query = [], mixed $body = null, array $headers = []): ?array
    {
        $raw = (string) $this->request($method, $path, $query, $body, $headers)->getBody();

        if ($raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function backoff(int $attempt): float
    {
        $base = min(0.5 * (2 ** $attempt), 8.0);

        // +-25 % jitter, so many clients that failed together do not retry together.
        return $base * (0.75 + mt_rand() / mt_getrandmax() * 0.5);
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private static function queryString(array $query): string
    {
        $parts = [];

        foreach ($query as $key => $value) {
            if ($value === null) {
                continue;
            }

            $value = match (true) {
                is_bool($value) => $value ? 'true' : 'false',
                $value instanceof \BackedEnum => (string) $value->value,
                is_scalar($value) || $value instanceof \Stringable => (string) $value,
                default => throw new \InvalidArgumentException("The query parameter [{$key}] must be a scalar."),
            };

            $parts[] = rawurlencode((string) $key).'='.rawurlencode($value);
        }

        return $parts === [] ? '' : '?'.implode('&', $parts);
    }
}
