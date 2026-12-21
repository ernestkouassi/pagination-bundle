<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Pagination\FilterExpression\ORM;

use Doctrine\ORM\Query\Expr\Func;
use Doctrine\ORM\QueryBuilder;
use Oka\PaginationBundle\Exception\BadFilterExpressionException;
use Oka\PaginationBundle\Pagination\FilterExpression\EvaluationResult;

/**
 * @author Cedrick Oka Baidai <okacedrick@gmail.com>
 */
class RegexpLikeFilterExpression extends AbstractORMFilterExpression
{
    public function evaluate(object $queryBuilder, string $field, mixed $value, string $castType, int &$boundCounter = 1): EvaluationResult
    {
        if (!$queryBuilder instanceof QueryBuilder) {
            throw static::createUnsupportedQueryBuilderException($queryBuilder);
        }

        $matches = [];

        if (!preg_match(self::getExpressionPattern(), $value, $matches)) {
            throw new BadFilterExpressionException(sprintf('The orm rLike filter expression does not support the following value "%s".', $value));
        }

        if (null === $queryBuilder->getEntityManager()->getConfiguration()->getCustomStringFunction('REGEXP_LIKE')) {
            throw new BadFilterExpressionException('The rLike filter expression is not available: the "REGEXP_LIKE" DQL function is not registered.');
        }

        $arguments = [$field, '?'.$boundCounter];
        $parameters = [$boundCounter => trim($matches['pattern'])];

        if ('' !== ($matches['matchType'] ?? '')) {
            ++$boundCounter;
            $arguments[] = '?'.$boundCounter;
            $parameters[$boundCounter] = $matches['matchType'];
        }

        return new EvaluationResult($queryBuilder->expr()->eq(new Func('REGEXP_LIKE', $arguments), 1), $parameters);
    }

    protected static function getExpressionPattern(): string
    {
        return '#^rLike\((?<pattern>.+),(?<matchType>[cimnu]{1,5})?\)$#i';
    }
}
