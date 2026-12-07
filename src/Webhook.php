<?php

declare(strict_types=1);

namespace Pushee;

use Pushee\Exceptions\WebhookSignatureException;

/**
 * Verifies the requests Pushee sends to your webhook endpoints (docs/webhooks.md).
 *
 * `Pushee-Signature` is `t=<unix seconds>,v1=<hex>`: the lowercase hex HMAC-SHA256 of
 * `<t>.<raw body>` keyed with the endpoint secret exactly as shown (`whsec_...`). Right after a
 * rotation there is a second `v1` signed with the previous secret; any match is accepted.
 *
 * ```php
 * $event = Webhook::constructEvent($request->getContent(), $request->header('Pushee-Signature'), $secret);
 * ```
 */
final class Webhook
{
    public const HEADER = 'Pushee-Signature';

    public const DEFAULT_TOLERANCE = 300;

    /**
     * Whether the raw body is signed by the secret and the timestamp is within `$tolerance` seconds.
     */
    public static function verify(string $payload, ?string $header, string $secret, int $tolerance = self::DEFAULT_TOLERANCE, ?int $now = null): bool
    {
        if ($header === null || $header === '' || $secret === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');

            if ($key === 't' && $value !== '' && ctype_digit($value)) {
                $timestamp = (int) $value;
            } elseif ($key === 'v1' && $value !== '') {
                $signatures[] = strtolower($value);
            }
        }

        if ($timestamp === null || $signatures === [] || abs(($now ?? time()) - $timestamp) > $tolerance) {
            return false;
        }

        $expected = self::signature($payload, $secret, $timestamp);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Verifies the request and decodes the event (`id`, `type`, `created_at`, `project_id`, `data`).
     *
     * @return array<string, mixed>
     *
     * @throws WebhookSignatureException
     */
    public static function constructEvent(string $payload, ?string $header, string $secret, int $tolerance = self::DEFAULT_TOLERANCE, ?int $now = null): array
    {
        if (! self::verify($payload, $header, $secret, $tolerance, $now)) {
            throw new WebhookSignatureException('The Pushee-Signature header is missing, stale or does not match the body.');
        }

        $event = json_decode($payload, true);

        if (! is_array($event) || ! is_string($event['type'] ?? null)) {
            throw new WebhookSignatureException('The webhook body is not a Pushee event.');
        }

        return $event;
    }

    /**
     * The header Pushee would send for this body, for tests of your own endpoint.
     */
    public static function sign(string $payload, string $secret, ?int $timestamp = null): string
    {
        $timestamp ??= time();

        return 't='.$timestamp.',v1='.self::signature($payload, $secret, $timestamp);
    }

    private static function signature(string $payload, string $secret, int $timestamp): string
    {
        return hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
    }
}
