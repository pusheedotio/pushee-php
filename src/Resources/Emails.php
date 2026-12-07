<?php

declare(strict_types=1);

namespace Pushee\Resources;

use Pushee\Page;

/**
 * Email campaigns and transactional email through your own provider (docs/email.md, docs/api.md "Email").
 */
final class Emails extends Resource
{
    protected const UNWRAPS_DATA = true;

    /**
     * Without an idempotency key the SDK generates one, so its own retries never send twice.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function create(array $params, ?string $idempotencyKey = null): array
    {
        return $this->send('POST', 'emails', $params, self::idempotency($idempotencyKey));
    }

    /**
     * @param  array{limit?: int, cursor?: string, status?: string, kind?: string}  $params
     */
    public function list(array $params = []): Page
    {
        return $this->page('emails', $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->fetch(self::path('emails', $id));
    }

    /**
     * @return array<string, mixed>
     */
    public function cancel(string $id): array
    {
        return $this->send('POST', self::path('emails', $id, 'cancel'));
    }
}
