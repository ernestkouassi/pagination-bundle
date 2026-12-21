<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Tests\Pagination\FilterExpression\DBAL;

use Oka\PaginationBundle\Pagination\FilterExpression\DBAL\EqualFilterExpression;
use Oka\PaginationBundle\Test\Document\Page;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * @author Cedrick Oka Baidai <okacedrick@gmail.com>
 *
 * @covers \Oka\PaginationBundle\Pagination\FilterExpression\DBAL\EqualFilterExpression
 */
class EqualFilterExpressionTest extends KernelTestCase
{
    /**
     * @var \Doctrine\ORM\EntityManager
     */
    protected $entityManager;

    /**
     * @var \Doctrine\ODM\MongoDB\DocumentManager
     */
    protected $documentManager;

    public function setUp(): void
    {
        static::bootKernel();

        $entityManager = static::getContainer()->get('doctrine.orm.entity_manager');
        $this->assertInstanceOf(\Doctrine\ORM\EntityManager::class, $entityManager);
        $this->entityManager = $entityManager;
        $documentManager = static::getContainer()->get('doctrine_mongodb.odm.document_manager');
        $this->assertInstanceOf(\Doctrine\ODM\MongoDB\DocumentManager::class, $documentManager);
        $this->documentManager = $documentManager;
    }

    public function testThatFilterCanSupportEvaluation(): void
    {
        $filterExpression = new EqualFilterExpression();

        $this->assertEquals(true, $filterExpression->supports($this->entityManager->createQueryBuilder(), 'eq(text)'));
        $this->assertEquals(true, $filterExpression->supports($this->documentManager->createQueryBuilder(Page::class), 'eq(text)'));
    }

    public function testThatFilterCanEvaluateOrmExpression(): void
    {
        $filterExpression = new EqualFilterExpression();
        $result = $filterExpression->evaluate($this->entityManager->createQueryBuilder(), 'p.field', 'eq(text)', 'string');
        $expr = $result->getExpr();

        $this->assertEquals('p.field = ?1', (string) $expr);
        $this->assertContains('text', $result->getParameters());
    }

    public function testThatFilterCanEvaluateOdmExpression(): void
    {
        $filterExpression = new EqualFilterExpression();
        $result = $filterExpression->evaluate($this->documentManager->createQueryBuilder(Page::class), 'field', 'eq(text)', 'string');
        /** @var \Doctrine\ODM\MongoDB\Query\Expr $expr */
        $expr = $result->getExpr();

        $this->assertEquals(['field' => 'text'], $expr->getQuery());
    }

    public function testThatFilterCastValue(): void
    {
        $filterExpression = new EqualFilterExpression();
        $result = $filterExpression->evaluate($this->entityManager->createQueryBuilder(), 'p.field', sprintf('eq(%s)', date('c')), 'datetime');
        $expr = $result->getExpr();

        $this->assertEquals('p.field = ?1', (string) $expr);
        $this->assertContainsOnlyInstancesOf(\DateTime::class, $result->getParameters());
    }
}
