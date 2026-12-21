<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Tests\Pagination\FilterExpression\ORM;

use Oka\PaginationBundle\Pagination\FilterExpression\ORM\InORMFilterExpression;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * @author Cedrick Oka Baidai <okacedrick@gmail.com>
 *
 * @covers \Oka\PaginationBundle\Pagination\FilterExpression\ORM\InORMFilterExpression
 */
class InORMFilterExpressionTest extends KernelTestCase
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
        $filterExpression = new InORMFilterExpression();

        $this->assertEquals(true, $filterExpression->supports($this->entityManager->createQueryBuilder(), 'in(1,2)'));
    }

    public function testThatFilterCanEvaluateExpression(): void
    {
        $filterExpression = new InORMFilterExpression();
        $queryBuilder = $this->entityManager->createQueryBuilder();

        $result = $filterExpression->evaluate($queryBuilder, 'p.field', 'in(1,2)', 'int');
        $expr = $result->getExpr();

        $this->assertEquals('p.field IN(?1,?2)', (string) $expr);
        $this->assertEquals([1 => 1, 2 => 2], $result->getParameters());
    }
}
