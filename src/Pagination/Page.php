<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Pagination;

/**
 * @author Cedrick Oka Baidai <okacedrick@gmail.com>
 */
class Page
{
    private int $page;
    private int $itemPerPage;

    /**
     * @var array<string, mixed>
     */
    private array $filters;

    /**
     * @var array<string, string>
     */
    private array $orderBy;
    private int $itemOffset;
    private int $fullyItems;

    /**
     * @var list<mixed>
     */
    private array $items;
    private int $pageNumber;

    /**
     * @var array<string, mixed>
     */
    private array $metadata;

    /**
     * @param array<string, mixed>  $filters
     * @param array<string, string> $orderBy
     * @param list<mixed>           $items
     * @param array<string, mixed>  $metadata
     */
    public function __construct(int $page, int $itemPerPage, array $filters, array $orderBy, int $itemOffset, int $fullyItems, array $items, array $metadata = [], ?int $maxPageNumber = null)
    {
        $this->page = $page;
        $this->itemPerPage = $itemPerPage;
        $this->filters = $filters;
        $this->orderBy = $orderBy;
        $this->itemOffset = $itemOffset;
        $this->fullyItems = $fullyItems;
        $this->items = $items;
        $this->metadata = $metadata;

        $this->pageNumber = max(1, (int) ceil($this->fullyItems / $this->itemPerPage));

        if (null !== $maxPageNumber) {
            $this->pageNumber = min($this->pageNumber, $maxPageNumber);
        }
    }

    public function getPage(): int
    {
        return $this->page;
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

    public function getItemOffset(): int
    {
        return $this->itemOffset;
    }

    public function getFullyItems(): int
    {
        return $this->fullyItems;
    }

    public function getPageNumber(): int
    {
        return $this->pageNumber;
    }

    /**
     * @return list<mixed>
     */
    public function getItems(): array
    {
        return $this->items;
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
    public function setMetadata(array $metadata): self
    {
        $this->metadata = $metadata;

        return $this;
    }

    /**
     * @param list<string> $exludedFields
     *
     * @return array<string, mixed>
     */
    public function toArray(array $exludedFields = []): array
    {
        $data = [
            'page' => $this->page,
            'itemPerPage' => $this->itemPerPage,
            'filters' => $this->filters,
            'orderBy' => $this->orderBy,
            'itemOffset' => $this->itemOffset,
            'fullyItems' => $this->fullyItems,
            'pageNumber' => $this->pageNumber,
            'items' => $this->items,
            'metadata' => $this->metadata,
        ];

        if (!empty($exludedFields)) {
            foreach ($exludedFields as $exludedField) {
                if (true === isset($data[$exludedField])) {
                    unset($data[$exludedField]);
                }
            }
        }

        return $data;
    }

    /**
     * @param list<mixed>          $items
     * @param array<string, mixed> $metadata
     */
    public static function fromQuery(Query $query, int $fullyItems = 0, array $items = [], array $metadata = []): self
    {
        return new Page(
            $query->getPage(),
            $query->getItemPerPage(),
            $query->getPublicCriteria(),
            $query->getQueryPart('orderBy'),
            $query->getItemOffset(),
            $fullyItems,
            $items,
            $metadata,
            $query->getMaxPageNumber()
        );
    }
}
