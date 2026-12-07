<?php

declare(strict_types=1);

namespace Pushee\Resources;

use Pushee\Http\Transport;
use Pushee\Page;

/**
 * SMS sent through your paired Android gateway phones (docs/api.md, "SMS").
 */
final class Sms extends Resource
{
    protected const UNWRAPS_DATA = true;

    public readonly SmsSubscribers $subscribers;

    public function __construct(Transport $transport)
    {
        parent::__construct($transport);
        $this->subscribers = new SmsSubscribers($transport);
    }

    /**
     * Creates an SMS send (`body` and an audience).
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->send('POST', 'sms', $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->fetch(self::path('sms', $id));
    }

    /**
     * The single messages of a send. `$params`: `status`, `cursor`.
     *
     * @param  array{status?: string, cursor?: string}  $params
     */
    public function messages(string $id, array $params = []): Page
    {
        return $this->page(self::path('sms', $id, 'messages'), $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function cancel(string $id): array
    {
        return $this->send('POST', self::path('sms', $id, 'cancel'));
    }
}
