<?php

declare(strict_types=1);

namespace Pushee\Resources;

/**
 * Custom events recorded from your server (docs/api.md, "POST /api/v1/events").
 */
final class Events extends Resource
{
    /**
     * Records 1 to 50 events. Each has a `name`, exactly one of `subscriber_id` and `external_id`, and
     * optionally `properties`, `value` and `notification` (attribution).
     *
     * @param  array<int, array<string, mixed>>  $events
     * @return array<string, mixed>
     */
    public function record(array $events): array
    {
        return $this->send('POST', 'events', ['events' => array_values($events)]);
    }
}
