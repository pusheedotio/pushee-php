<?php

declare(strict_types=1);

namespace Pushee\Resources;

use Pushee\Page;

/**
 * The Message Center (docs/api.md, "Message Center (inbox)").
 */
final class Inbox extends Resource
{
    /**
     * One inbox, newest first: exactly one of `subscriber` (a subscriber id) or `external_id`, and
     * optionally `limit` (1 to 50), `cursor` and `unread` (`true` for unread messages only).
     *
     * @param  array{subscriber?: string, external_id?: string, limit?: int, cursor?: string, unread?: bool}  $params
     */
    public function list(array $params): Page
    {
        if (isset($params['unread'])) {
            $params['unread'] = $params['unread'] ? 1 : 0;
        }

        return $this->page('inbox', $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->fetch(self::path('inbox', $id));
    }

    /**
     * Marks a message read (`['read' => true]`) or unread (`['read' => false]`).
     *
     * @param  array{read: bool}  $params
     * @return array<string, mixed>
     */
    public function update(string $id, array $params): array
    {
        return $this->send('PATCH', self::path('inbox', $id), $params);
    }

    public function delete(string $id): void
    {
        $this->transport->request('DELETE', self::path('inbox', $id));
    }
}
