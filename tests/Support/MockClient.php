<?php

declare(strict_types=1);

namespace Pushee\Tests\Support;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Pushee\Pushee;

/**
 * A PSR-18 client that answers from a queue and records every request: the mock server of the tests.
 */
final class MockClient implements ClientInterface
{
    public const API_KEY = 'sk_test_key';

    /** @var list<RequestInterface> */
    public array $requests = [];

    /** @var list<float> */
    public array $sleeps = [];

    /** @var list<ResponseInterface|\Throwable|\Closure(RequestInterface): ResponseInterface> */
    private array $queue = [];

    /**
     * @param  array<string, mixed>|list<mixed>|string|null  $body
     * @param  array<string, string>  $headers
     */
    public function push(int $status = 200, array|string|null $body = [], array $headers = []): self
    {
        $raw = is_string($body) ? $body : ($body === null ? '' : json_encode($body, JSON_THROW_ON_ERROR));
        $headers += is_string($body) || $body === null ? [] : ['Content-Type' => 'application/json'];
        $this->queue[] = new Response($status, $headers, $raw);

        return $this;
    }

    public function pushNetworkError(): self
    {
        $this->queue[] = new class('Connection refused') extends \RuntimeException implements NetworkExceptionInterface
        {
            public function getRequest(): RequestInterface
            {
                return (new HttpFactory)->createRequest('GET', 'https://pushee.io');
            }
        };

        return $this;
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;
        $next = array_shift($this->queue) ?? new Response(200, ['Content-Type' => 'application/json'], '{}');

        if ($next instanceof \Throwable) {
            throw $next;
        }

        return $next instanceof \Closure ? $next($request) : $next;
    }

    public function last(): RequestInterface
    {
        return $this->requests[count($this->requests) - 1];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function lastJson(): ?array
    {
        $body = (string) $this->last()->getBody();

        return $body === '' ? null : json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    }

    public function client(int $maxRetries = 2, float $maxRetryDelay = 60.0): Pushee
    {
        $factory = new HttpFactory;

        return new Pushee(
            apiKey: self::API_KEY,
            maxRetries: $maxRetries,
            maxRetryDelay: $maxRetryDelay,
            httpClient: $this,
            requestFactory: $factory,
            streamFactory: $factory,
            sleep: function (float $seconds): void {
                $this->sleeps[] = $seconds;
            },
        );
    }
}
