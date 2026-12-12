<?php

declare(strict_types=1);

namespace Pushee\Resources;

use Pushee\Page;

/**
 * In-app messages: what the app SDKs show inside the app (docs/api.md, "In-app messages").
 */
final class InAppMessages extends Resource
{
    /**
     * @param  array{limit?: int, cursor?: string, status?: string}  $params
     */
    public function list(array $params = []): Page
    {
        return $this->page('in-app-messages', $params);
    }

    /**
     * @param  array<string, mixed>  $params  `name`, `content` and optionally `status`, `priority`,
     *                                        `audience`, `triggers`, `frequency`, `starts_at`, `ends_at`
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->send('POST', 'in-app-messages', $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->fetch(self::path('in-app-messages', $id));
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function update(string $id, array $params): array
    {
        return $this->send('PATCH', self::path('in-app-messages', $id), self::object($params));
    }

    public function delete(string $id): void
    {
        $this->transport->request('DELETE', self::path('in-app-messages', $id));
    }
}
