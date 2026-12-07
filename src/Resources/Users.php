<?php

declare(strict_types=1);

namespace Pushee\Resources;

/**
 * Users: everything stored under one external id, and the GDPR export and erasure (docs/api.md, "Users").
 */
final class Users extends Resource
{
    /**
     * @return array<string, mixed>
     */
    public function get(string $externalId): array
    {
        return $this->fetch(self::path('users', $externalId));
    }

    /**
     * Sets, changes and removes (`null`) aliases. Answers the user's aliases afterwards.
     *
     * @param  array<string, string|null>  $aliases
     * @return array<string, mixed>
     */
    public function updateAliases(string $externalId, array $aliases): array
    {
        return $this->send('PUT', self::path('users', $externalId, 'aliases'), ['aliases' => self::object($aliases)]);
    }

    /**
     * Everything the project holds about the user (GDPR art. 15 and 20).
     *
     * @return array<string, mixed>
     */
    public function export(string $externalId): array
    {
        return $this->fetch(self::path('users', $externalId, 'export'));
    }

    /**
     * Erases the user in the background (GDPR art. 17). Poll `erasure($result['id'])` until its
     * `status` is `completed`.
     *
     * @return array<string, mixed> the erasure
     */
    public function erase(string $externalId): array
    {
        return $this->send('DELETE', self::path('users', $externalId));
    }

    /**
     * @return array<string, mixed>
     */
    public function erasure(string $id): array
    {
        return $this->fetch(self::path('erasures', $id));
    }
}
