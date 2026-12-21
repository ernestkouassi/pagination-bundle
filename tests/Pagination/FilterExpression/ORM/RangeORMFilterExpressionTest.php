<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Tests\Pagination\FilterExpression\ORM;

use Oka\PaginationBundle\Exception\ObjectManagerNotSupportedException;
use Oka\PaginationBundle\Pagination\FilterExpression\ORM\RangeORMFilterExpression;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * @author Cedrick Oka Baidai <okacedrick@gmail.com>
 *
 * @covers \Oka\PaginationBundle\Pagination\FilterExpression\ORM\RangeORMFilterExpression
 */
class RangeORMFilterExpressionTest extends KernelTestCase
{
    /**
     * @var \Doctrine\ORM\EntityManager
     */
    protected $entityManager;

    public function setUp(): void
    {
        static::bootKernel();

        $entityManager = static::getContainer()->get('doctrine.orm.entity_manager');
        $this->assertInstanceOf(\Doctrine\ORM\EntityManager::class, $entityManager);
        $this->entityManager = $entityManager;
    }

    public function testThatFilterCanSupportEvaluation(): void
    {
        $filterExpression = new RangeORMFilterExpression();

        $this->assertEquals(true, $filterExpression->supports($this->entityManager->createQueryBuilder(), 'range[1,2]'));
    }

    public function testThatAZeroBoundIsKept(): void
    {
        $result = (new RangeORMFilterExpression())->evaluate($this->entityManager->createQueryBuilder(), 'p.field', 'range[0,10]', 'int');

        $this->assertSame('p.field >= ?1 AND p.field <= ?2', (string) $result->getExpr());
        $this->assertSame([1 => 0, 2 => 10], $result->getParameters());

        $result = (new RangeORMFilterExpression())->evaluate($this->entityManager->createQueryBuilder(), 'p.field', 'range[0,]', 'int');

        $this->assertSame('p.field >= ?1', (string) $result->getExpr());
        $this->assertSame([1 => 0], $result->getParameters());

        $result = (new RangeORMFilterExpression())->evaluate($this->entityManager->createQueryBuilder(), 'p.field', 'range[,0]', 'int');

        $this->assertSame('p.field <= ?1', (string) $result->getExpr());
        $this->assertSame([1 => 0], $result->getParameters());
    }

    public function testThatAnUnsupportedQueryBuilderIsRejected(): void
    {
        $this->expectException(ObjectManagerNotSupportedException::class);

        (new RangeORMFilterExpression())->evaluate(new \stdClass(), 'p.field', 'range[0,10]', 'int');
    }

    public function testThatFilterCanEvaluateExpression(): void
    {
        $filterExpression = new RangeORMFilterExpression();
        $queryBuilder = $this->entityManager->createQueryBuilder();

        $result = $filterExpression->evaluate($queryBuilder, 'p.field', 'range[1,2]', 'int');
        $expr = $result->getExpr();

        $this->assertEquals('p.field >= ?1 AND p.field <= ?2', (string) $expr);
        $this->assertEquals([1 => 1, 2 => 2], $result->getParameters());

        $result = $filterExpression->evaluate($queryBuilder, 'p.field', 'range]1,2]', 'int');
        $expr = $result->getExpr();

        $this->assertEquals('p.field > ?1 AND p.field <= ?2', (string) $expr);
        $this->assertEquals([1 => 1, 2 => 2], $result->getParameters());

        $result = $filterExpression->evaluate($queryBuilder, 'p.field', 'range[1,3[', 'int');
        $expr = $result->getExpr();

        $this->assertEquals('p.field >= ?1 AND p.field < ?2', (string) $expr);
        $this->assertEquals([1 => 1, 2 => 3], $result->getParameters());

        $result = $filterExpression->evaluate($queryBuilder, 'p.field', 'range]1,2[', 'int');
        $expr = $result->getExpr();

        $this->assertEquals('p.field > ?1 AND p.field < ?2', (string) $expr);
        $this->assertEquals([1 => 1, 2 => 2], $result->getParameters());

        $result = $filterExpression->evaluate($queryBuilder, 'p.field', 'range]1,[', 'int');
        $expr = $result->getExpr();

        $this->assertEquals('p.field > ?1', (string) $expr);
        $this->assertEquals([1 => 1], $result->getParameters());

        $result = $filterExpression->evaluate($queryBuilder, 'p.field', 'range],2[', 'int');
        $expr = $result->getExpr();

        $this->assertEquals('p.field < ?1', (string) $expr);
        $this->assertEquals([1 => 2], $result->getParameters());
    }
}
