<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Exception;

/**
 * @author Cedrick Oka Baidai <okacedrick@gmail.com>
 */
class SortAttributeNotAvailableException extends PaginationException
{
    /**
     * @var list<string>
     */
    private array $sort;

    /**
     * @param list<string> $sort
     */
    public function __construct(array $sort, string $message = '', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);

        $this->sort = $sort;
    }

    /**
     * @return list<string>
     */
    public function getSort(): array
    {
        return $this->sort;
    }
}
