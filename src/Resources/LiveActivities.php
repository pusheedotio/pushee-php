<?php

declare(strict_types=1);

namespace Pushee\Resources;

/**
 * iOS Live Activities (docs/live-activities.md). Start, update and end take an idempotency key; the
 * SDK generates one when you pass none, so its own retries never push twice.
 */
final class LiveActivities extends Resource
{
    protected const UNWRAPS_DATA = true;

    /**
     * @return array<string, mixed>
     */
    public function get(string $activityId): array
    {
        return $this->fetch(self::path('live-activities', $activityId));
    }

    /**
     * @return array<string, mixed>
     */
    public function getUpdate(string $updateId): array
    {
        return $this->fetch(self::path('live-activity-updates', $updateId));
    }

    /**
     * Starts activities of `$activityType` with push-to-start.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function start(string $activityType, array $params, ?string $idempotencyKey = null): array
    {
        return $this->send('POST', self::path('live-activities', $activityType, 'start'), $params, self::idempotency($idempotencyKey));
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function update(string $activityId, array $params, ?string $idempotencyKey = null): array
    {
        return $this->send('POST', self::path('live-activities', $activityId, 'update'), $params, self::idempotency($idempotencyKey));
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function end(string $activityId, array $params = [], ?string $idempotencyKey = null): array
    {
        return $this->send('POST', self::path('live-activities', $activityId, 'end'), self::object($params), self::idempotency($idempotencyKey));
    }
}
