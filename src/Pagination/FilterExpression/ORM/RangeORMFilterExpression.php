<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Pagination\FilterExpression\ORM;

use Doctrine\ORM\Query\Expr\Comparison;
use Doctrine\ORM\QueryBuilder;
use Oka\PaginationBundle\Exception\BadFilterExpressionException;
use Oka\PaginationBundle\Pagination\Filter;
use Oka\PaginationBundle\Pagination\FilterExpression\EvaluationResult;
use Oka\PaginationBundle\Pagination\FilterExpression\RangeFilterExpressionTrait;

/**
 * @author Cedrick Oka Baidai <okacedrick@gmail.com>
 */
class RangeORMFilterExpression extends AbstractORMFilterExpression
{
    use RangeFilterExpressionTrait;

    public function evaluate(object $queryBuilder, string $field, mixed $value, string $castType, int &$boundCounter = 1): EvaluationResult
    {
        if (!$queryBuilder instanceof QueryBuilder) {
            throw static::createUnsupportedQueryBuilderException($queryBuilder);
        }

        $matches = [];

        if (!preg_match(self::getExpressionPattern(), $value, $matches)) {
            throw new BadFilterExpressionException(sprintf('The orm range filter expression does not support the following value "%s".', $value));
        }

        $start = trim($matches['start']);
        $end = trim($matches['end']);

        if ('' !== $start && '' !== $end) {
            $startBoundCounter = $boundCounter;
            $endBoundCounter = ++$boundCounter;

            return new EvaluationResult(
                $queryBuilder->expr()->andX(
                    $this->createGreaterExpr($queryBuilder, $field, $matches['leftOperator'], '?'.$startBoundCounter),
                    $this->createLessExpr($queryBuilder, $field, $matches['rightOperator'], '?'.$endBoundCounter)
                ),
                [$startBoundCounter => Filter::castTo($start, $castType), $endBoundCounter => Filter::castTo($end, $castType)]
            );
        }

        if ('' !== $start) {
            return new EvaluationResult(
                $this->createGreaterExpr($queryBuilder, $field, $matches['leftOperator'], '?'.$boundCounter),
                [$boundCounter => Filter::castTo($start, $castType)]
            );
        }

        if ('' !== $end) {
            return new EvaluationResult(
                $this->createLessExpr($queryBuilder, $field, $matches['rightOperator'], '?'.$boundCounter),
                [$boundCounter => Filter::castTo($end, $castType)]
            );
        }

        throw new BadFilterExpressionException('The range filter expression requires left or right value.');
    }

    /**
     * @return Comparison
     */
    protected function createGreaterExpr(QueryBuilder $queryBuilder, string $field, string $leftOperator, string $placeholder)
    {
        return ']' === $leftOperator ?
            $queryBuilder->expr()->gt($field, $placeholder) :
            $queryBuilder->expr()->gte($field, $placeholder);
    }

    /**
     * @return Comparison
     */
    protected function createLessExpr(QueryBuilder $queryBuilder, string $field, string $rightOperator, string $placeholder)
    {
        return '[' === $rightOperator ?
            $queryBuilder->expr()->lt($field, $placeholder) :
            $queryBuilder->expr()->lte($field, $placeholder);
    }
}
