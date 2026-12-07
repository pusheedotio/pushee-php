<?php

declare(strict_types=1);

namespace Pushee\Http;

use GuzzleHttp\Client;
use Http\Discovery\Psr18ClientDiscovery;
use Psr\Http\Client\ClientInterface;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpClient\Psr18Client;

/**
 * The PSR-18 client used when none is passed in. PSR-18 has no timeout setting, so Guzzle and the
 * Symfony client (the common ones) are created directly with the timeout; anything else comes from
 * php-http/discovery as it is.
 *
 * @internal
 */
final class DefaultClient
{
    public static function create(float $timeout): ClientInterface
    {
        if (class_exists(Client::class)) {
            return new Client([
                'timeout' => $timeout,
                'connect_timeout' => min($timeout, 10.0),
                'http_errors' => false,
                'allow_redirects' => false,
            ]);
        }

        if (class_exists(Psr18Client::class) && class_exists(HttpClient::class)) {
            return new Psr18Client(
                HttpClient::create(['timeout' => $timeout, 'max_duration' => $timeout, 'max_redirects' => 0]),
            );
        }

        return Psr18ClientDiscovery::find();
    }
}
