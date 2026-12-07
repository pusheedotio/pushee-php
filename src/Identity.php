<?php

declare(strict_types=1);

namespace Pushee;

/**
 * Identity verification (docs/sdk-contract.md, "identity_hash"): your server computes the hash of the
 * signed-in user's external id with the project's identity secret and hands it to the app, which
 * sends it with the external id. Keep the identity secret on your server.
 */
final class Identity
{
    /**
     * Lowercase hex HMAC-SHA256 of the external id, keyed with the identity secret.
     */
    public static function hash(string $externalId, string $identitySecret): string
    {
        if ($identitySecret === '') {
            throw new \InvalidArgumentException('The identity secret is empty.');
        }

        return hash_hmac('sha256', $externalId, $identitySecret);
    }
}
