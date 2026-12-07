<?php

declare(strict_types=1);

namespace Pushee\Resources;

use Pushee\Page;

/**
 * Devices (docs/api.md, "Subscribers").
 */
final class Subscribers extends Resource
{
    /**
     * `$params`: `limit`, `cursor`, `external_id`, `identity_verified`, `status`, `platform`,
     * `tag_key`, `tag_value`, `tag`.
     *
     * @param  array<string, scalar|null>  $params
     */
    public function list(array $params = []): Page
    {
        return $this->page('subscribers', $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->fetch(self::path('subscribers', $id));
    }

    public function delete(string $id): void
    {
        $this->transport->request('DELETE', self::path('subscribers', $id));
    }

    /**
     * Sets tags; a `null` value removes that tag. Answers the device's tags afterwards.
     *
     * @param  array<string, scalar|null>  $tags
     * @return array<string, mixed>
     */
    public function updateTags(string $id, array $tags): array
    {
        return $this->send('PUT', self::path('subscribers', $id, 'tags'), ['tags' => self::object($tags)]);
    }

    /**
     * Sets the external id; `null` clears it.
     *
     * @return array<string, mixed>
     */
    public function setExternalId(string $id, ?string $externalId): array
    {
        return $this->send('PUT', self::path('subscribers', $id, 'external-id'), ['external_id' => $externalId]);
    }

    /**
     * The devices of up to 100 external ids. `$verifiedOnly`: only devices whose external id is
     * verified against the identity secret (use it before a sensitive push by subscriber id).
     *
     * @param  array<int, string>  $externalIds
     * @return array<string, mixed>
     */
    public function lookup(array $externalIds, bool $verifiedOnly = false): array
    {
        return $this->send('POST', 'subscribers/lookup', ['external_ids' => array_values($externalIds), 'verified_only' => $verifiedOnly]);
    }
}
