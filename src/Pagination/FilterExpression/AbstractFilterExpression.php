<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Pagination\FilterExpression;

use Oka\PaginationBundle\Exception\ObjectManagerNotSupportedException;

/**
 * @author Cedrick Oka Baidai <okacedrick@gmail.com>
 */
abstract class AbstractFilterExpression implements FilterExpressionInterface
{
    public function supports(object $queryBuilder, mixed $value): bool
    {
        return is_string($value) && 1 === preg_match(static::getExpressionPattern(), $value);
    }

    protected static function createUnsupportedQueryBuilderException(object $queryBuilder): ObjectManagerNotSupportedException
    {
        return new ObjectManagerNotSupportedException(sprintf('The query builder class "%s" is not supported by the "%s" filter expression.', get_debug_type($queryBuilder), static::class));
    }

    abstract protected static function getExpressionPattern(): string;
}
