<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Pagination;

use Symfony\Component\Routing\Route;

/**
 * @author Cedrick Oka Baidai <okacedrick@gmail.com>
 */
final class Configuration
{
    private string $dbDriver;
    private int $itemPerPage;
    private int $maxPageNumber;

    /**
     * @var array{delimiter: string, order: array<string, string>}
     */
    private array $sort;

    /**
     * @var array<string, string>
     */
    private array $queryMappings;
    private FilterBag $filters;
    private ?string $objectManagerName;
    private ?string $className;
    private ?Route $route;

    /**
     * @var array{enabled?: bool, template?: string}
     */
    private array $twig;
    private ?int $maxItemPerPage;

    /**
     * @var array{enabled: bool, tie_breaker: string}
     */
    private array $cursor;

    /**
     * @param array{delimiter: string, order: array<string, string>} $sort
     * @param array<string, string>                                  $queryMappings
     * @param array{enabled?: bool, template?: string}               $twig
     * @param array{enabled: bool, tie_breaker: string}              $cursor
     */
    public function __construct(string $dbDriver, int $itemPerPage, int $maxPageNumber, array $sort, array $queryMappings, FilterBag $filters, ?string $objectManagerName = null, ?string $className = null, ?Route $route = null, array $twig = [], ?int $maxItemPerPage = null, array $cursor = ['enabled' => false, 'tie_breaker' => 'id'])
    {
        if ($diff = array_diff(array_keys($twig), ['enabled', 'template'])) {
            throw new \InvalidArgumentException(sprintf('The following options given "%s" for the arguments "$twig" are not valids.', implode(',', $diff)));
        }

        $this->dbDriver = $dbDriver;
        $this->itemPerPage = $itemPerPage;
        $this->maxPageNumber = $maxPageNumber;
        $this->sort = $sort;
        $this->filters = $filters;
        $this->objectManagerName = $objectManagerName;
        $this->className = $className;
        $this->queryMappings = $queryMappings;
        $this->route = $route;
        $this->twig = $twig;
        $this->maxItemPerPage = $maxItemPerPage;
        $this->cursor = $cursor;
    }

    public function getDBDriver(): string
    {
        return $this->dbDriver;
    }

    public function getItemPerPage(): int
    {
        return $this->itemPerPage;
    }

    public function getMaxItemPerPage(): ?int
    {
        return $this->maxItemPerPage;
    }

    public function isCursorEnabled(): bool
    {
        return true === $this->cursor['enabled'];
    }

    public function getCursorTieBreaker(): string
    {
        return $this->cursor['tie_breaker'];
    }

    public function getMaxPageNumber(): int
    {
        return $this->maxPageNumber;
    }

    public function setMaxPageNumber(int $maxPageNumber): self
    {
        $this->maxPageNumber = $maxPageNumber;

        return $this;
    }

    /**
     * @return array{delimiter: string, order: array<string, string>}
     */
    public function getSort(): array
    {
        return $this->sort;
    }

    /**
     * @return array<string, string>
     */
    public function getQueryMappings(): array
    {
        return $this->queryMappings;
    }

    public function getFilters(): FilterBag
    {
        return $this->filters;
    }

    public function getObjectManagerName(): ?string
    {
        return $this->objectManagerName;
    }

    public function getClassName(): ?string
    {
        return $this->className;
    }

    public function getRoute(): ?Route
    {
        return $this->route;
    }

    /**
     * @return array{enabled?: bool, template?: string}
     */
    public function getTwig(): array
    {
        return $this->twig;
    }
}
