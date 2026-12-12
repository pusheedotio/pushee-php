<?php

declare(strict_types=1);

namespace Pushee\Resources;

use Pushee\Page;

/**
 * Push notifications (docs/api.md, "POST /api/v1/notifications").
 */
final class Notifications extends Resource
{
    /**
     * Creates (sends or schedules) a notification. `$params` takes every field of the API as is:
     * `title`, `body`, `localized`, `template_id`, `image_url`, `data`, `actions`, `collapse_id`,
     * `thread_id`, `ios_interruption_level`, `android_channel_id`, one targeting field (`all`,
     * `subscriber_ids`, `external_ids`, `segment_id`, `filters`), `schedule`, `throttle_per_minute`,
     * `ignore_frequency_cap`, `variants`, `ab_test`.
     *
     * Without an idempotency key the SDK generates one, so its own retries never send twice. Pass
     * your own (an order id, ...) to make retries across processes safe as well.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed> the notification
     */
    public function create(array $params, ?string $idempotencyKey = null): array
    {
        return $this->send('POST', 'notifications', $params, self::idempotency($idempotencyKey));
    }

    /**
     * Newest first. `$params`: `limit` (1 to 100), `cursor`, `status`, `recurrence_id` (the runs of a
     * recurring notification).
     *
     * @param  array{limit?: int, cursor?: string, status?: string, recurrence_id?: string}  $params
     */
    public function list(array $params = []): Page
    {
        return $this->page('notifications', $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->fetch(self::path('notifications', $id));
    }

    /**
     * Cancels a scheduled or queued notification.
     *
     * @return array<string, mixed>
     */
    public function cancel(string $id): array
    {
        return $this->send('POST', self::path('notifications', $id, 'cancel'));
    }

    /**
     * Sends the failed deliveries of a finished notification again. Answers `retried`,
     * `not_retryable` and the `notification`.
     *
     * @return array<string, mixed>
     */
    public function retryFailed(string $id): array
    {
        return $this->send('POST', self::path('notifications', $id, 'retry-failed'));
    }

    /**
     * Sends the winner of a `winner` A/B test now: `$variant` (`A` to `J`), or null for the leader.
     *
     * @return array<string, mixed>
     */
    public function pickWinner(string $id, ?string $variant = null): array
    {
        return $this->send('POST', self::path('notifications', $id, 'ab-test', 'winner'), self::object($variant === null ? [] : ['variant' => $variant]));
    }
}
