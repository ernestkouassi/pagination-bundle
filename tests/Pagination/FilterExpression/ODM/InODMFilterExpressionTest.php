<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Tests\Pagination\FilterExpression\ODM;

use Oka\PaginationBundle\Pagination\FilterExpression\ODM\InODMFilterExpression;
use Oka\PaginationBundle\Test\Document\Page;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * @author Cedrick Oka Baidai <okacedrick@gmail.com>
 *
 * @covers \Oka\PaginationBundle\Pagination\FilterExpression\ODM\InODMFilterExpression
 */
class InODMFilterExpressionTest extends KernelTestCase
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
        $filterExpression = new InODMFilterExpression();

        $this->assertEquals(true, $filterExpression->supports($this->documentManager->createQueryBuilder(Page::class), 'in(1,2)'));
    }

    public function testThatFilterCanEvaluateExpression(): void
    {
        $filterExpression = new InODMFilterExpression();
        $queryBuilder = $this->documentManager->createQueryBuilder(Page::class);

        $result = $filterExpression->evaluate($queryBuilder, 'field', 'in(1,2)', 'int');
        /** @var \Doctrine\ODM\MongoDB\Query\Expr $expr */
        $expr = $result->getExpr();

        $this->assertEquals(['field' => ['$in' => [1, 2]]], $expr->getQuery());
        $this->assertEmpty($result->getParameters());
    }
}
