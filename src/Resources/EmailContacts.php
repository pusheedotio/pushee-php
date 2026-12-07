<?php

declare(strict_types=1);

namespace Pushee\Resources;

use Pushee\Page;

/**
 * Email contacts (docs/api.md, "Email").
 */
final class EmailContacts extends Resource
{
    protected const UNWRAPS_DATA = true;

    /**
     * @param  array{limit?: int, cursor?: string, email?: string, external_id?: string, status?: string}  $params
     */
    public function list(array $params = []): Page
    {
        return $this->page('email-contacts', $params);
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->send('POST', 'email-contacts', $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->fetch(self::path('email-contacts', $id));
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function update(string $id, array $params): array
    {
        return $this->send('PATCH', self::path('email-contacts', $id), self::object($params));
    }

    public function delete(string $id): void
    {
        $this->transport->request('DELETE', self::path('email-contacts', $id));
    }
}
