<?php

declare(strict_types=1);

namespace Pushee\Resources;

use Pushee\Page;

/**
 * Phone numbers that receive SMS (docs/api.md, "SMS").
 */
final class SmsSubscribers extends Resource
{
    protected const UNWRAPS_DATA = true;

    /**
     * @param  array{phone?: string, external_id?: string, status?: string, cursor?: string}  $params
     */
    public function list(array $params = []): Page
    {
        return $this->page('sms/subscribers', $params);
    }

    /**
     * @param  array<string, mixed>  $params  `phone` (E.164) and optionally `external_id`, `tags`, `language`, ...
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->send('POST', 'sms/subscribers', $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->fetch(self::path('sms', 'subscribers', $id));
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function update(string $id, array $params): array
    {
        return $this->send('PATCH', self::path('sms', 'subscribers', $id), self::object($params));
    }

    public function delete(string $id): void
    {
        $this->transport->request('DELETE', self::path('sms', 'subscribers', $id));
    }

    /**
     * @param  array<string, scalar|null>  $tags  a `null` value removes the tag
     * @return array<string, mixed>
     */
    public function updateTags(string $id, array $tags): array
    {
        return $this->send('PUT', self::path('sms', 'subscribers', $id, 'tags'), ['tags' => self::object($tags)]);
    }

    /**
     * @return array<string, mixed>
     */
    public function setExternalId(string $id, ?string $externalId): array
    {
        return $this->send('PUT', self::path('sms', 'subscribers', $id, 'external-id'), ['external_id' => $externalId]);
    }
}
