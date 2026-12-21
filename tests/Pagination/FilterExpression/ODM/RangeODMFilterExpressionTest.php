<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Tests\Pagination\FilterExpression\ODM;

use Doctrine\ODM\MongoDB\Query\Expr;
use Oka\PaginationBundle\Pagination\FilterExpression\ODM\RangeODMFilterExpression;
use Oka\PaginationBundle\Test\Document\Page;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * @author Cedrick Oka Baidai <okacedrick@gmail.com>
 *
 * @covers \Oka\PaginationBundle\Pagination\FilterExpression\ODM\RangeODMFilterExpression
 */
class RangeODMFilterExpressionTest extends KernelTestCase
{
    /**
     * @var \Doctrine\ODM\MongoDB\DocumentManager
     */
    protected $documentManager;

    public function setUp(): void
    {
        static::bootKernel();

        $documentManager = static::getContainer()->get('doctrine_mongodb.odm.document_manager');
        $this->assertInstanceOf(\Doctrine\ODM\MongoDB\DocumentManager::class, $documentManager);
        $this->documentManager = $documentManager;
    }

    public function testThatFilterCanSupportEvaluation(): void
    {
        $filterExpression = new RangeODMFilterExpression();

        $this->assertEquals(true, $filterExpression->supports($this->documentManager->createQueryBuilder(Page::class), 'range[1,2]'));
    }

    public function testThatAZeroBoundIsKept(): void
    {
        $result = (new RangeODMFilterExpression())->evaluate($this->documentManager->createQueryBuilder(Page::class), 'field', 'range[0,10]', 'int');
        $expr = $result->getExpr();

        $this->assertInstanceOf(Expr::class, $expr);
        $this->assertSame(['$and' => [['field' => ['$gte' => 0]], ['field' => ['$lte' => 10]]]], $expr->getQuery());

        $expr = (new RangeODMFilterExpression())->evaluate($this->documentManager->createQueryBuilder(Page::class), 'field', 'range[0,]', 'int')->getExpr();

        $this->assertInstanceOf(Expr::class, $expr);
        $this->assertSame(['field' => ['$gte' => 0]], $expr->getQuery());

        $expr = (new RangeODMFilterExpression())->evaluate($this->documentManager->createQueryBuilder(Page::class), 'field', 'range[,0]', 'int')->getExpr();

        $this->assertInstanceOf(Expr::class, $expr);
        $this->assertSame(['field' => ['$lte' => 0]], $expr->getQuery());
    }

    public function testThatFilterCanEvaluateExpression(): void
    {
        $filterExpression = new RangeODMFilterExpression();
        $queryBuilder = $this->documentManager->createQueryBuilder(Page::class);

        $result = $filterExpression->evaluate($queryBuilder, 'field', 'range[1,2]', 'int');
        /** @var Expr $expr */
        $expr = $result->getExpr();

        $this->assertEquals(['$and' => [['field' => ['$gte' => 1]], ['field' => ['$lte' => 2]]]], $expr->getQuery());
        $this->assertEmpty($result->getParameters());

        $result = $filterExpression->evaluate($queryBuilder, 'field', 'range]1,2]', 'int');
        /** @var Expr $expr */
        $expr = $result->getExpr();

        $this->assertEquals(['$and' => [['field' => ['$gt' => 1]], ['field' => ['$lte' => 2]]]], $expr->getQuery());
        $this->assertEmpty($result->getParameters());

        $result = $filterExpression->evaluate($queryBuilder, 'field', 'range[1,2[', 'int');
        /** @var Expr $expr */
        $expr = $result->getExpr();

        $this->assertEquals(['$and' => [['field' => ['$gte' => 1]], ['field' => ['$lt' => 2]]]], $expr->getQuery());
        $this->assertEmpty($result->getParameters());

        $result = $filterExpression->evaluate($queryBuilder, 'field', 'range]1,2[', 'int');
        /** @var Expr $expr */
        $expr = $result->getExpr();

        $this->assertEquals(['$and' => [['field' => ['$gt' => 1]], ['field' => ['$lt' => 2]]]], $expr->getQuery());
        $this->assertEmpty($result->getParameters());

        $result = $filterExpression->evaluate($queryBuilder, 'field', 'range]1,[', 'int');
        /** @var Expr $expr */
        $expr = $result->getExpr();

        $this->assertEquals(['field' => ['$gt' => 1]], $expr->getQuery());
        $this->assertEmpty($result->getParameters());

        $result = $filterExpression->evaluate($queryBuilder, 'field', 'range],2[', 'int');
        /** @var Expr $expr */
        $expr = $result->getExpr();

        $this->assertEquals(['field' => ['$lt' => 2]], $expr->getQuery());
        $this->assertEmpty($result->getParameters());
    }
}
