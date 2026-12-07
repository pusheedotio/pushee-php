<?php

declare(strict_types=1);

namespace Pushee\Resources;

/**
 * Webhook endpoints (docs/api.md, "Webhooks"). To verify the requests Pushee sends, see `Pushee\Webhook`.
 */
final class Webhooks extends Resource
{
    /**
     * @return list<array<string, mixed>>
     */
    public function list(): array
    {
        return array_values($this->fetch('webhooks')['data'] ?? []);
    }

    /**
     * Creates an endpoint. The answer holds its signing `secret`, shown this once.
     *
     * @param  array{url: string, events: list<string>, description?: string|null, enabled?: bool}  $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->send('POST', 'webhooks', $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->fetch(self::path('webhooks', $id));
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function update(string $id, array $params): array
    {
        return $this->send('PATCH', self::path('webhooks', $id), self::object($params));
    }

    public function delete(string $id): void
    {
        $this->transport->request('DELETE', self::path('webhooks', $id));
    }

    /**
     * A new secret, answered once. The previous one keeps signing for `$gracePeriodHours` (0 to 72,
     * Pushee's default 24 when null); 0 stops it at once.
     *
     * @return array<string, mixed>
     */
    public function rotateSecret(string $id, ?int $gracePeriodHours = null): array
    {
        return $this->send('POST', self::path('webhooks', $id, 'rotate-secret'), self::object($gracePeriodHours === null ? [] : ['grace_period_hours' => $gracePeriodHours]));
    }

    /**
     * Queues a `webhook.test` event for this endpoint only.
     *
     * @return array{event_id?: string, delivery_id?: string}
     */
    public function test(string $id): array
    {
        return $this->send('POST', self::path('webhooks', $id, 'test'));
    }
}
