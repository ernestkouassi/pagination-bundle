<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Pagination\FilterExpression;

use Doctrine\ODM\MongoDB\Query\Builder;
use Doctrine\ORM\QueryBuilder;
use Oka\PaginationBundle\Exception\ObjectManagerNotSupportedException;
use Oka\PaginationBundle\Pagination\Filter;

/**
 * @author Cedrick Oka Baidai <okacedrick@gmail.com>
 */
class FilterExpressionHandler
{
    /**
     * @var list<FilterExpressionInterface>
     */
    private array $filterExpressions = [];

    /**
     * @param iterable<FilterExpressionInterface> $filterExpressions
     */
    public function __construct(iterable $filterExpressions = [])
    {
        foreach ($filterExpressions as $filterExpression) {
            $this->addFilterExpression($filterExpression);
        }
    }

    /**
     * @return void
     */
    public function addFilterExpression(FilterExpressionInterface $filterExpression)
    {
        $this->filterExpressions[] = $filterExpression;
    }

    public function evaluate(object $queryBuilder, string $field, mixed $value, string $castType, ?string $propertyType = null, int &$boundCounter = 1): void
    {
        if (!$queryBuilder instanceof Builder && !$queryBuilder instanceof QueryBuilder) {
            throw new ObjectManagerNotSupportedException(sprintf('The query builder class "%s" is not supported.', get_debug_type($queryBuilder)));
        }

        $evaluated = false;

        foreach ($this->filterExpressions as $filterExpression) {
            if (false === $filterExpression->supports($queryBuilder, $value)) {
                continue;
            }

            $result = $filterExpression->evaluate($queryBuilder, $field, $value, $castType, $boundCounter);

            if ($queryBuilder instanceof Builder) {
                $queryBuilder->addAnd($result->getExpr());
            } else {
                $queryBuilder->andWhere($result->getExpr());

                foreach ($result->getParameters() as $name => $value) {
                    $queryBuilder->setParameter($name, $value, $propertyType);
                }
                ++$boundCounter;
            }

            $evaluated = true;
            break;
        }

        if (true === $evaluated) {
            return;
        }

        $value = Filter::castTo($value, $castType);

        if ($queryBuilder instanceof Builder) {
            $queryBuilder->field($field)->equals($value);
        } else {
            $queryBuilder->andWhere($queryBuilder->expr()->eq($field, '?'.$boundCounter));
            $queryBuilder->setParameter($boundCounter, $value, $propertyType);
            ++$boundCounter;
        }
    }
}
