<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Pagination\FilterExpression\ORM;

use Doctrine\ORM\QueryBuilder;
use Oka\PaginationBundle\Exception\BadFilterExpressionException;
use Oka\PaginationBundle\Pagination\Filter;
use Oka\PaginationBundle\Pagination\FilterExpression\EvaluationResult;

/**
 * @author Cedrick Oka Baidai <okacedrick@gmail.com>
 */
class InORMFilterExpression extends AbstractORMFilterExpression
{
    public function evaluate(object $queryBuilder, string $field, mixed $value, string $castType, int &$boundCounter = 1): EvaluationResult
    {
        if (!$queryBuilder instanceof QueryBuilder) {
            throw static::createUnsupportedQueryBuilderException($queryBuilder);
        }

        $matches = [];

        if (!preg_match(self::getExpressionPattern(), $value, $matches)) {
            throw new BadFilterExpressionException(sprintf('The in filter expression does not support the following pattern "%s".', $value));
        }

        $values = [];
        $parameters = [];

        foreach (explode(',', $matches[1]) as $value) {
            $parameters[$boundCounter] = Filter::castTo($value, $castType);
            $values[] = '?'.$boundCounter;
            ++$boundCounter;
        }
        --$boundCounter;

        return new EvaluationResult($queryBuilder->expr()->in($field, implode(',', $values)), $parameters);
    }

    protected static function getExpressionPattern(): string
    {
        return '#^in\((.+)\)$#i';
    }
}
