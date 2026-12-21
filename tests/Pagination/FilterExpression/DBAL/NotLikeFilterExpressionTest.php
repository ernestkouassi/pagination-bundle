<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Tests\Pagination\FilterExpression\DBAL;

use Doctrine\ODM\MongoDB\Iterator\Iterator;
use Oka\PaginationBundle\Pagination\FilterExpression\DBAL\NotLikeFilterExpression;
use Oka\PaginationBundle\Test\Document\Article;
use Oka\PaginationBundle\Test\Document\Page;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * @author Cedrick Oka Baidai <okacedrick@gmail.com>
 *
 * @covers \Oka\PaginationBundle\Pagination\FilterExpression\DBAL\NotLikeFilterExpression
 */
class NotLikeFilterExpressionTest extends KernelTestCase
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
        $filterExpression = new NotLikeFilterExpression();

        $this->assertEquals(true, $filterExpression->supports($this->entityManager->createQueryBuilder(), 'notLike(text)'));
        $this->assertEquals(true, $filterExpression->supports($this->documentManager->createQueryBuilder(Page::class), 'notLike(text)'));
    }

    public function testThatFilterCanEvaluateOrmExpression(): void
    {
        $filterExpression = new NotLikeFilterExpression();
        $result = $filterExpression->evaluate($this->entityManager->createQueryBuilder(), 'p.field', 'notLike(text)', 'string');
        $expr = $result->getExpr();

        $this->assertEquals('p.field NOT LIKE ?1', (string) $expr);
        $this->assertContains('text', $result->getParameters());
    }

    public function testThatFilterCanEvaluateOdmExpression(): void
    {
        $filterExpression = new NotLikeFilterExpression();
        $result = $filterExpression->evaluate($this->documentManager->createQueryBuilder(Page::class), 'field', 'notLike(text)', 'string');
        /** @var \Doctrine\ODM\MongoDB\Query\Expr $expr */
        $expr = $result->getExpr();

        $this->assertEquals(['field' => ['$not' => new \MongoDB\BSON\Regex('text', 'i')]], $expr->getQuery());
    }

    public function testThatTheOdmExpressionCanBeExecuted(): void
    {
        $queryBuilder = $this->documentManager->createQueryBuilder(Article::class);
        $result = (new NotLikeFilterExpression())->evaluate($queryBuilder, 'ownerId', 'notLike(a.b%)', 'string');
        $queryBuilder->addAnd($result->getExpr());

        $result = $queryBuilder->getQuery()->execute();

        $this->assertInstanceOf(Iterator::class, $result);
    }
}
