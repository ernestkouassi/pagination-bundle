<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Pagination;

use Doctrine\ODM\MongoDB\Iterator\Iterator;
use Doctrine\ODM\MongoDB\Mapping\ClassMetadata as OdmClassMetadata;
use Doctrine\ODM\MongoDB\Query\Builder;
use Doctrine\ODM\MongoDB\Query\Expr;
use Doctrine\ORM\Mapping\ClassMetadata as OrmClassMetadata;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\Mapping\ClassMetadata;
use Doctrine\Persistence\ObjectManager;
use Oka\PaginationBundle\Exception\ObjectManagerNotSupportedException;
use Oka\PaginationBundle\Exception\SortAttributeNotAvailableException;
use Oka\PaginationBundle\Pagination\FilterExpression\FilterExpressionHandler;

/**
 * @author Ernest KOUASSI <ernestkouassi02@gmail.com>
 */
class CursorQuery extends AbstractQuery
{
    /**
     * @param array<string, mixed>  $criteria
     * @param array<string, string> $orderBy
     */
    public function __construct(
        ObjectManager $objectManager,
        FilterExpressionHandler $filterHandler,
        private readonly CursorEncoder $cursorEncoder,
        private readonly string $managerName,
        string $className,
        int $itemPerPage,
        FilterBag $filters,
        private readonly string $tieBreaker,
        private readonly ?string $cursor = null,
        array $criteria = [],
        array $orderBy = [],
    ) {
        parent::__construct($objectManager, $filterHandler, $className, $itemPerPage, $filters, $criteria, $orderBy);
    }

    public function getCursor(): ?string
    {
        return $this->cursor;
    }

    public function execute(): CursorPage
    {
        $classMetadata = $this->objectManager->getClassMetadata($this->className);
        $sorting = $this->resolveSorting($classMetadata);

        $this->applyCriteria($classMetadata);

        if (null !== $this->cursor) {
            $this->applySeek($classMetadata, $sorting, $this->cursorEncoder->decode($this->cursor, $this->managerName, $sorting));
        }

        $items = $this->fetch($sorting);
        $nextCursor = null;

        if (count($items) > $this->itemPerPage) {
            $items = array_slice($items, 0, $this->itemPerPage);
            $nextCursor = $this->cursorEncoder->encode($this->managerName, $sorting, $this->extractValues($classMetadata, $sorting, end($items)));
        }

        return new CursorPage($this->itemPerPage, $this->getPublicCriteria(), $sorting, $items, $nextCursor);
    }

    /**
     * @param ClassMetadata<object> $classMetadata
     *
     * @return array<string, string> property name => ASC|DESC, ending with the tie-breaker
     */
    private function resolveSorting(ClassMetadata $classMetadata): array
    {
        if (false === $this->isUniqueField($classMetadata, $this->tieBreaker)) {
            throw new \LogicException(sprintf('The cursor tie-breaker "%s" of the "%s" pagination manager must be a unique, non-nullable field.', $this->tieBreaker, $this->managerName));
        }

        $sorting = [];

        foreach ($this->queryParts['orderBy'] as $sort => $direction) {
            $sorting[$this->getSortPropertyName($sort)] = strtoupper($direction);
        }

        if (false === isset($sorting[$this->tieBreaker])) {
            $sorting[$this->tieBreaker] = [] === $sorting ? 'ASC' : reset($sorting);
        }

        foreach (array_keys($sorting) as $propertyName) {
            if (false === $classMetadata->hasField($propertyName) || ($classMetadata instanceof OrmClassMetadata && true === $this->isNullableField($classMetadata, $propertyName))) {
                throw new SortAttributeNotAvailableException([$propertyName], sprintf('The sort attribute "%s" cannot be used with cursor pagination: only non-nullable fields can be sorted.', $propertyName));
            }
        }

        return $sorting;
    }

    /**
     * @param ClassMetadata<object> $classMetadata
     * @param array<string, string> $sorting
     * @param list<mixed>           $values
     */
    private function applySeek(ClassMetadata $classMetadata, array $sorting, array $values): void
    {
        $properties = array_keys($sorting);
        $queryBuilder = $this->dbalQueryBuilder;

        if ($queryBuilder instanceof QueryBuilder) {
            $expr = $queryBuilder->expr();
            $placeholders = [];

            foreach ($properties as $index => $propertyName) {
                $placeholders[$index] = '?'.$this->boundCounter;
                $queryBuilder->setParameter($this->boundCounter, $values[$index], $classMetadata->getTypeOfField($propertyName));
                ++$this->boundCounter;
            }

            $seek = $expr->orX();

            foreach ($properties as $index => $propertyName) {
                $branch = $expr->andX();

                for ($previous = 0; $previous < $index; ++$previous) {
                    $branch->add($expr->eq($this->qualify($properties[$previous]), $placeholders[$previous]));
                }

                $branch->add('DESC' === $sorting[$propertyName] ?
                    $expr->lt($this->qualify($propertyName), $placeholders[$index]) :
                    $expr->gt($this->qualify($propertyName), $placeholders[$index]));
                $seek->add($branch);
            }

            $queryBuilder->andWhere($seek);

            return;
        }

        if (!$queryBuilder instanceof Builder) {
            throw new ObjectManagerNotSupportedException(sprintf('The query builder class "%s" is not supported.', get_debug_type($queryBuilder)));
        }

        $seek = $queryBuilder->expr();

        foreach ($properties as $index => $propertyName) {
            $after = $this->createDocumentAfterExpr($queryBuilder, $propertyName, $sorting[$propertyName], $values[$index]);

            if (null === $after) {
                continue;
            }

            $branch = $queryBuilder->expr();

            for ($previous = 0; $previous < $index; ++$previous) {
                $branch->field($properties[$previous])->equals($values[$previous]);
            }

            $seek->addOr($branch->addAnd($after));
        }

        $queryBuilder->addAnd($seek);
    }

    /**
     * MongoDB sorts a null or missing value before any other value.
     */
    private function createDocumentAfterExpr(Builder $queryBuilder, string $propertyName, string $direction, mixed $value): ?Expr
    {
        $expr = $queryBuilder->expr();

        if ('ASC' === $direction) {
            return null === $value ?
                $expr->field($propertyName)->notEqual(null) :
                $expr->field($propertyName)->gt($value);
        }

        if (null === $value) {
            return null;
        }

        return $expr
            ->addOr($queryBuilder->expr()->field($propertyName)->lt($value))
            ->addOr($queryBuilder->expr()->field($propertyName)->equals(null));
    }

    /**
     * @param array<string, string> $sorting
     *
     * @return list<mixed>
     */
    private function fetch(array $sorting): array
    {
        $queryBuilder = $this->dbalQueryBuilder;

        if ($queryBuilder instanceof QueryBuilder) {
            foreach ($sorting as $propertyName => $direction) {
                $queryBuilder->addOrderBy($this->qualify($propertyName), $this->createOrderByDirection($direction));
            }

            if (true === $this->queryParts['distinct']) {
                $queryBuilder->distinct();
            }

            return $queryBuilder->addSelect($this->dqlAlias)
                ->setMaxResults($this->itemPerPage + 1)
                ->getQuery()
                ->getResult();
        }

        if (!$queryBuilder instanceof Builder) {
            throw new ObjectManagerNotSupportedException(sprintf('The query builder class "%s" is not supported.', get_debug_type($queryBuilder)));
        }

        $builder = $queryBuilder->find();

        foreach ($sorting as $propertyName => $direction) {
            $builder->sort($propertyName, $direction);
        }

        $result = $builder->limit($this->itemPerPage + 1)->getQuery()->execute();

        if (!$result instanceof Iterator) {
            throw new \UnexpectedValueException('The MongoDB find query did not return an iterator.');
        }

        return array_values($result->toArray());
    }

    /**
     * @param ClassMetadata<object> $classMetadata
     * @param array<string, string> $sorting
     *
     * @return list<mixed>
     */
    private function extractValues(ClassMetadata $classMetadata, array $sorting, object $item): array
    {
        if (!$classMetadata instanceof OrmClassMetadata && !$classMetadata instanceof OdmClassMetadata) {
            throw new ObjectManagerNotSupportedException(sprintf('The class metadata "%s" is not supported.', get_debug_type($classMetadata)));
        }

        return array_map(
            static fn (string $propertyName): mixed => $classMetadata->getFieldValue($item, $propertyName),
            array_keys($sorting)
        );
    }

    private function qualify(string $propertyName): string
    {
        return sprintf('%s.%s', $this->dqlAlias, $propertyName);
    }

    /**
     * @param ClassMetadata<object> $classMetadata
     */
    private function isUniqueField(ClassMetadata $classMetadata, string $fieldName): bool
    {
        if (false === $classMetadata->hasField($fieldName) || true === $this->isNullableField($classMetadata, $fieldName)) {
            return false;
        }

        if (true === $classMetadata->isIdentifier($fieldName)) {
            return 1 === count($classMetadata->getIdentifierFieldNames());
        }

        return $classMetadata instanceof OrmClassMetadata && true === $classMetadata->isUniqueField($fieldName);
    }

    /**
     * @param ClassMetadata<object> $classMetadata
     */
    private function isNullableField(ClassMetadata $classMetadata, string $fieldName): bool
    {
        if (true === $classMetadata->isIdentifier($fieldName)) {
            return false;
        }

        return ($classMetadata instanceof OrmClassMetadata || $classMetadata instanceof OdmClassMetadata) && true === $classMetadata->isNullable($fieldName);
    }
}
