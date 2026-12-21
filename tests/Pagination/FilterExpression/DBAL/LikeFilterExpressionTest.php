<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Tests\Pagination\FilterExpression\DBAL;

use Oka\PaginationBundle\Pagination\FilterExpression\DBAL\LikeFilterExpression;
use Oka\PaginationBundle\Test\Document\Page;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * @author Cedrick Oka Baidai <okacedrick@gmail.com>
 *
 * @covers \Oka\PaginationBundle\Pagination\FilterExpression\DBAL\LikeFilterExpression
 */
class LikeFilterExpressionTest extends KernelTestCase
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
        $filterExpression = new LikeFilterExpression();

        $this->assertEquals(true, $filterExpression->supports($this->entityManager->createQueryBuilder(), 'like(text)'));
        $this->assertEquals(true, $filterExpression->supports($this->documentManager->createQueryBuilder(Page::class), 'like(text)'));
    }

    public function testThatFilterCanEvaluateOrmExpression(): void
    {
        $filterExpression = new LikeFilterExpression();
        $result = $filterExpression->evaluate($this->entityManager->createQueryBuilder(), 'p.field', 'like(text)', 'string');
        $expr = $result->getExpr();

        $this->assertEquals('p.field LIKE ?1', (string) $expr);
        $this->assertContains('text', $result->getParameters());
    }

    public function testThatFilterCanEvaluateOdmExpression(): void
    {
        $filterExpression = new LikeFilterExpression();
        $result = $filterExpression->evaluate($this->documentManager->createQueryBuilder(Page::class), 'field', 'like(text)', 'string');
        /** @var \Doctrine\ODM\MongoDB\Query\Expr $expr */
        $expr = $result->getExpr();

        $this->assertEquals(['field' => new \MongoDB\BSON\Regex('text', 'i')], $expr->getQuery());
    }

    public function testThatRegexMetacharactersAreMatchedLiterallyByTheOdmExpression(): void
    {
        $filterExpression = new LikeFilterExpression();
        $result = $filterExpression->evaluate($this->documentManager->createQueryBuilder(Page::class), 'field', 'like(a.b(c)*%d_e)', 'string');

        $this->assertEquals(['field' => new \MongoDB\BSON\Regex('a\\.b\\(c\\)\\*.*d.?e', 'i')], $result->getExpr()->getQuery());
    }
}
