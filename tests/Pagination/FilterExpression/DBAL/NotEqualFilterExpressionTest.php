<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Tests\Pagination\FilterExpression\DBAL;

use Oka\PaginationBundle\Pagination\FilterExpression\DBAL\NotEqualFilterExpression;
use Oka\PaginationBundle\Test\Document\Page;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * @author Cedrick Oka Baidai <okacedrick@gmail.com>
 *
 * @covers \Oka\PaginationBundle\Pagination\FilterExpression\DBAL\NotEqualFilterExpression
 */
class NotEqualFilterExpressionTest extends KernelTestCase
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
        $filterExpression = new NotEqualFilterExpression();

        $this->assertEquals(true, $filterExpression->supports($this->entityManager->createQueryBuilder(), 'neq(text)'));
        $this->assertEquals(true, $filterExpression->supports($this->documentManager->createQueryBuilder(Page::class), 'neq(text)'));
    }

    public function testThatFilterCanEvaluateOrmExpression(): void
    {
        $filterExpression = new NotEqualFilterExpression();
        $result = $filterExpression->evaluate($this->entityManager->createQueryBuilder(), 'p.field', 'neq(text)', 'string');
        $expr = $result->getExpr();

        $this->assertEquals('p.field <> ?1', (string) $expr);
        $this->assertContains('text', $result->getParameters());
    }

    public function testThatFilterCanEvaluateOdmExpression(): void
    {
        $filterExpression = new NotEqualFilterExpression();
        $result = $filterExpression->evaluate($this->documentManager->createQueryBuilder(Page::class), 'field', 'neq(text)', 'string');
        /** @var \Doctrine\ODM\MongoDB\Query\Expr $expr */
        $expr = $result->getExpr();

        $this->assertEquals(['field' => ['$ne' => 'text']], $expr->getQuery());
    }
}
