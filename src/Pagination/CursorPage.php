<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Pagination;

/**
 * @author Ernest KOUASSI <ernestkouassi02@gmail.com>
 */
class CursorPage
{
    /**
     * @param array<string, mixed>  $filters
     * @param array<string, string> $orderBy  property name => ASC|DESC
     * @param list<mixed>           $items
     * @param array<string, mixed>  $metadata
     */
    public function __construct(
        private readonly int $itemPerPage,
        private readonly array $filters,
        private readonly array $orderBy,
        private readonly array $items,
        private readonly ?string $nextCursor,
        private array $metadata = [],
    ) {
    }

    public function getItemPerPage(): int
    {
        return $this->itemPerPage;
    }

    /**
     * @return array<string, mixed>
     */
    public function getFilters(): array
    {
        return $this->filters;
    }

    /**
     * @return array<string, string>
     */
    public function getOrderBy(): array
    {
        return $this->orderBy;
    }

    /**
     * @return list<mixed>
     */
    public function getItems(): array
    {
        return $this->items;
    }

    public function getNextCursor(): ?string
    {
        return $this->nextCursor;
    }

    public function hasNext(): bool
    {
        return null !== $this->nextCursor;
    }

    /**
     * @return array<string, mixed>
     */
    public function getMetadata(): array
    {
        return $this->metadata;
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public function setMetadata(array $metadata): static
    {
        $this->metadata = $metadata;

        return $this;
    }

    /**
     * @param list<string> $excludedFields
     *
     * @return array<string, mixed>
     */
    public function toArray(array $excludedFields = []): array
    {
        return array_diff_key([
            'itemPerPage' => $this->itemPerPage,
            'filters' => $this->filters,
            'orderBy' => $this->orderBy,
            'nextCursor' => $this->nextCursor,
            'hasNext' => $this->hasNext(),
            'items' => $this->items,
            'metadata' => $this->metadata,
        ], array_flip($excludedFields));
    }
}
