<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Tests\Pagination;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Oka\PaginationBundle\Exception\BadFilterExpressionException;
use Oka\PaginationBundle\Exception\PaginationException;
use Oka\PaginationBundle\Exception\SortAttributeNotAvailableException;
use Oka\PaginationBundle\Pagination\FilterBag;
use Oka\PaginationBundle\Pagination\FilterExpression\FilterExpressionHandler;
use Oka\PaginationBundle\Pagination\PaginationManager;
use Oka\PaginationBundle\Pagination\Query;
use Oka\PaginationBundle\Tests\Fixtures\ArticleInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * @author Cedrick Oka Baidai <okacedrick@gmail.com>
 *
 * @covers \Oka\PaginationBundle\Pagination\PaginationManager
 */
class PaginationManagerTest extends KernelTestCase
{
    public function setUp(): void
    {
        $kernel = self::bootKernel();

        if ('test' !== $kernel->getEnvironment()) {
            throw new \LogicException('Execution only in Test environment possible!');
        }

        $this->initDatabase($kernel);
    }

    public function testThatPaginateEntityPage(): void
    {
        $filterValue = sprintf('neq(%s)', date('c'));

        /** @var PaginationManager $paginationManager */
        $paginationManager = static::getContainer()->get(PaginationManager::class);
        $request = new Request(['createdAt' => $filterValue, 'sort' => 'createdAt', 'desc' => 'number']);

        $page = $paginationManager->paginate('page_orm', $request);
        $this->assertEquals(1, $page->getPage());
        $this->assertEquals(1, $page->getPageNumber());
        $this->assertEquals(0, $page->getFullyItems());
        $this->assertEquals(['createdAt' => $filterValue], $page->getFilters());
    }

    public function testThatPaginateDocumentPage(): void
    {
        $filterValue = sprintf('neq(%s)', date('c'));

        /** @var PaginationManager $paginationManager */
        $paginationManager = static::getContainer()->get(PaginationManager::class);
        $request = new Request(['createdAt' => $filterValue, 'sort' => 'createdAt', 'desc' => 'number']);

        $page = $paginationManager->paginate(\Oka\PaginationBundle\Test\Document\Page::class, $request);
        $this->assertEquals(1, $page->getPage());
        $this->assertEquals(1, $page->getPageNumber());
        $this->assertEquals(0, $page->getFullyItems());
        $this->assertEquals(['createdAt' => $filterValue], $page->getFilters());

        $page = $paginationManager->paginate('page_mongodb', $request);
        $this->assertEquals(1, $page->getPage());
        $this->assertEquals(1, $page->getPageNumber());
        $this->assertEquals(0, $page->getFullyItems());
        $this->assertEquals(['createdAt' => $filterValue], $page->getFilters());
    }

    public function testThatTheCallerCriteriaTakePrecedenceOverTheRequest(): void
    {
        $query = $this->paginationManager()->createQuery('article_orm', new Request(['rank' => '2']), ['rank' => 1]);

        $this->assertSame(['rank' => 1], $query->getQueryPart('where'));
    }

    public function testThatThePageDoesNotExposePrivateCriteria(): void
    {
        $page = $this->paginationManager()->paginate('article_orm', new Request(['rank' => '1']), ['ownerId' => 'alice']);

        $this->assertSame(['rank' => '1'], $page->getFilters());
        $this->assertSame(['rank' => '1'], $page->toArray()['filters']);
    }

    public function testThatTheItemPerPageIsCappedByTheManager(): void
    {
        $query = $this->paginationManager()->createQuery('article_orm', new Request(['item_per_page' => '1000']));

        $this->assertSame(10, $query->getItemPerPage());
    }

    public function testThatTheItemPerPageIsNotCappedByDefault(): void
    {
        $query = $this->paginationManager()->createQuery('page_orm', new Request(['item_per_page' => '1000']));

        $this->assertSame(1000, $query->getItemPerPage());
    }

    public function testThatAZeroItemPerPageIsRejected(): void
    {
        $this->expectException(PaginationException::class);

        $this->paginationManager()->createQuery('article_orm', new Request(['item_per_page' => '0']));
    }

    public function testThatAnInvalidFilterValueIsRejected(): void
    {
        $this->expectException(BadFilterExpressionException::class);

        $this->paginationManager()->paginate('article_orm', new Request(['createdAt' => 'not-a-date']));
    }

    public function testThatARegexpFilterIsRejectedWhenTheRegexpLikeFunctionIsNotRegistered(): void
    {
        $this->expectException(BadFilterExpressionException::class);

        $this->paginationManager()->paginate('article_orm', new Request(['rank' => 'rLike(^1,)']));
    }

    /**
     * @dataProvider requestedPageProvider
     */
    public function testThatTheRequestedPageIsKeptWithinTheAllowedPages(string $requestedPage, int $page, int $itemOffset): void
    {
        $query = $this->paginationManager()->createQuery('article_orm', new Request(['page' => $requestedPage]));

        $this->assertSame($page, $query->getPage());
        $this->assertSame($itemOffset, $query->getItemOffset());
    }

    /**
     * @return iterable<string, array{string, int, int}>
     */
    public static function requestedPageProvider(): iterable
    {
        yield 'beyond the last allowed page' => ['99999', 400, 1995];
        yield 'zero' => ['0', 1, 0];
        yield 'negative' => ['-3', 1, 0];
        yield 'allowed' => ['3', 3, 10];
    }

    public function testThatASortAttributeEqualToZeroIsRefused(): void
    {
        $this->expectException(SortAttributeNotAvailableException::class);

        $this->paginationManager()->createQuery('article_orm', new Request(['sort' => '0']));
    }

    public function testThatAQueryOnAClassThatDoesNotExistIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Query($this->entityManager(), new FilterExpressionHandler(), 'App\\Entity\\Missing', 10, 400, new FilterBag(), 1);
    }

    public function testThatAQueryOnAnInterfaceIsAccepted(): void
    {
        $query = new Query($this->entityManager(), new FilterExpressionHandler(), ArticleInterface::class, 10, 400, new FilterBag(), 1);

        $this->assertSame(ArticleInterface::class, $query->getClassName());
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get('doctrine.orm.entity_manager');
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);

        return $entityManager;
    }

    private function paginationManager(): PaginationManager
    {
        $paginationManager = static::getContainer()->get(PaginationManager::class);
        $this->assertInstanceOf(PaginationManager::class, $paginationManager);

        return $paginationManager;
    }

    private function initDatabase(KernelInterface $kernel): void
    {
        /** @var EntityManagerInterface $em */
        $em = $kernel->getContainer()->get('doctrine.orm.entity_manager');
        $metaData = $em->getMetadataFactory()->getAllMetadata();

        if (true === method_exists($em->getConfiguration(), 'setUseSchemaEditorApi')) {
            $em->getConfiguration()->setUseSchemaEditorApi(true);
        }

        $schemaTool = new SchemaTool($em);
        $schemaTool->updateSchema($metaData);
    }
}
