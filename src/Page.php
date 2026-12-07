<?php

declare(strict_types=1);

namespace Pushee;

/**
 * One page of a cursor list (`{"data": [...], "next_cursor": ...}`).
 *
 * `foreach ($page as $item)` walks this page only; `$page->autoPaging()` walks this page and every
 * page after it, fetching them as it goes.
 *
 * @implements \IteratorAggregate<int, array<string, mixed>>
 */
final class Page implements \Countable, \IteratorAggregate
{
    /**
     * @param  list<array<string, mixed>>  $data
     * @param  \Closure(string): Page  $fetch  loads the page after a cursor
     */
    public function __construct(
        public readonly array $data,
        public readonly ?string $nextCursor,
        private readonly \Closure $fetch,
    ) {}

    /**
     * @param  array<string, mixed>|null  $response
     * @param  \Closure(string): Page  $fetch
     */
    public static function fromResponse(?array $response, \Closure $fetch): self
    {
        $data = is_array($response['data'] ?? null) ? array_values($response['data']) : [];
        $cursor = $response['next_cursor'] ?? null;

        return new self($data, is_string($cursor) && $cursor !== '' ? $cursor : null, $fetch);
    }

    public function hasMore(): bool
    {
        return $this->nextCursor !== null;
    }

    public function next(): ?self
    {
        return $this->nextCursor === null ? null : ($this->fetch)($this->nextCursor);
    }

    /**
     * Every item of this page and the pages after it.
     *
     * @return \Generator<int, array<string, mixed>>
     */
    public function autoPaging(): \Generator
    {
        $page = $this;

        while ($page !== null) {
            foreach ($page->data as $item) {
                yield $item;
            }

            $page = $page->next();
        }
    }

    public function count(): int
    {
        return count($this->data);
    }

    /**
     * @return \ArrayIterator<int, array<string, mixed>>
     */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->data);
    }
}
