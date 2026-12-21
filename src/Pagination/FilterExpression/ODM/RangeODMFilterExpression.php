<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Pagination\FilterExpression\ODM;

use Doctrine\ODM\MongoDB\Query\Builder;
use Doctrine\ODM\MongoDB\Query\Expr;
use Oka\PaginationBundle\Exception\BadFilterExpressionException;
use Oka\PaginationBundle\Pagination\Filter;
use Oka\PaginationBundle\Pagination\FilterExpression\EvaluationResult;
use Oka\PaginationBundle\Pagination\FilterExpression\RangeFilterExpressionTrait;

/**
 * @author Cedrick Oka Baidai <okacedrick@gmail.com>
 */
class RangeODMFilterExpression extends AbstractODMFilterExpression
{
    use RangeFilterExpressionTrait;

    public function evaluate(object $queryBuilder, string $field, mixed $value, string $castType, int &$boundCounter = 1): EvaluationResult
    {
        if (!$queryBuilder instanceof Builder) {
            throw static::createUnsupportedQueryBuilderException($queryBuilder);
        }

        $matches = [];

        if (!preg_match(self::getExpressionPattern(), $value, $matches)) {
            throw new BadFilterExpressionException(sprintf('The odm range filter expression does not support the following value "%s".', $value));
        }

        $start = trim($matches['start']);
        $end = trim($matches['end']);

        if ('' !== $start && '' !== $end) {
            return new EvaluationResult($queryBuilder->expr()->addAnd(
                $this->createGreaterExpr($queryBuilder, $field, $matches['leftOperator'], Filter::castTo($start, $castType)),
                $this->createLessExpr($queryBuilder, $field, $matches['rightOperator'], Filter::castTo($end, $castType))
            ));
        }

        if ('' !== $start) {
            return new EvaluationResult($this->createGreaterExpr($queryBuilder, $field, $matches['leftOperator'], Filter::castTo($start, $castType)));
        }

        if ('' !== $end) {
            return new EvaluationResult($this->createLessExpr($queryBuilder, $field, $matches['rightOperator'], Filter::castTo($end, $castType)));
        }

        throw new BadFilterExpressionException('The range filter expression requires left or right value.');
    }

    /**
     * @return Expr
     */
    protected function createGreaterExpr(Builder $queryBuilder, string $field, string $leftOperator, mixed $start)
    {
        return ']' === $leftOperator ?
            $queryBuilder->expr()->field($field)->gt($start) :
            $queryBuilder->expr()->field($field)->gte($start);
    }

    /**
     * @return Expr
     */
    protected function createLessExpr(Builder $queryBuilder, string $field, string $rightOperator, mixed $end)
    {
        return '[' === $rightOperator ?
            $queryBuilder->expr()->field($field)->lt($end) :
            $queryBuilder->expr()->field($field)->lte($end);
    }
}
