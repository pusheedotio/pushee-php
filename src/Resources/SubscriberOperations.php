<?php

declare(strict_types=1);

namespace Pushee\Resources;

/**
 * Tag, untag, delete or export many devices in the background (docs/api.md, "POST /api/v1/subscriber-operations").
 */
final class SubscriberOperations extends Resource
{
    /**
     * Starts an operation. Poll `get($result['id'])` until its `status` is `completed` or `failed`.
     *
     * @param  array<string, mixed>  $params  `type` (`tag`, `untag`, `delete`, `export`), `selection`
     *                                        and, as the type needs, `of`, `key`, `value`, `confirm`
     * @return array<string, mixed> the operation
     */
    public function start(array $params): array
    {
        return $this->send('POST', 'subscriber-operations', $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->fetch(self::path('subscriber-operations', $id));
    }
}
