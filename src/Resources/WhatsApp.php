<?php

declare(strict_types=1);

namespace Pushee\Resources;

use Pushee\Http\Transport;

/**
 * WhatsApp messages through your own WhatsApp Business Account (docs/api.md, "WhatsApp").
 */
final class WhatsApp extends Resource
{
    protected const UNWRAPS_DATA = true;

    public readonly WhatsAppSubscribers $subscribers;

    public function __construct(Transport $transport)
    {
        parent::__construct($transport);
        $this->subscribers = new WhatsAppSubscribers($transport);
    }

    /**
     * Sends one message: a recipient (`to`, `subscriber_id` or `external_id`) and either a
     * `template` (`name`, `language`, `parameters`) or `text`. Answers the queued message.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->send('POST', 'whatsapp/messages', $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->fetch(self::path('whatsapp', 'messages', $id));
    }

    /**
     * The templates as last synced: `['data' => [...], 'synced_at' => ...]`. `$params`: `status` (`APPROVED`, ...).
     *
     * @param  array{status?: string}  $params
     * @return array<string, mixed>
     */
    public function templates(array $params = []): array
    {
        return $this->fetch('whatsapp/templates', $params);
    }
}
