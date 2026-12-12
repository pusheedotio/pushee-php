<?php

declare(strict_types=1);

namespace Pushee\Resources;

use Pushee\Page;

/**
 * Phone numbers that opted in to WhatsApp messages (docs/api.md, "WhatsApp subscribers").
 */
final class WhatsAppSubscribers extends Resource
{
    protected const UNWRAPS_DATA = true;

    /**
     * @param  array{phone?: string, external_id?: string, status?: string, cursor?: string}  $params
     */
    public function list(array $params = []): Page
    {
        return $this->page('whatsapp/subscribers', $params);
    }

    /**
     * Records an opt-in; a known number is subscribed again.
     *
     * @param  array<string, mixed>  $params  `phone` and `opt_in` (`true`), optionally `opted_in_at`,
     *                                        `external_id`, `language`, `timezone`, `tags`
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->send('POST', 'whatsapp/subscribers', $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->fetch(self::path('whatsapp', 'subscribers', $id));
    }

    public function delete(string $id): void
    {
        $this->transport->request('DELETE', self::path('whatsapp', 'subscribers', $id));
    }

    /**
     * Unsubscribes the number and cancels its queued messages.
     *
     * @return array<string, mixed>
     */
    public function optOut(string $id): array
    {
        return $this->send('POST', self::path('whatsapp', 'subscribers', $id, 'opt-out'));
    }
}
