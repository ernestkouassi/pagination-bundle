<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Tests\Kernel;

use Oka\PaginationBundle\Pagination\PaginationManager;
use PHPUnit\Framework\TestCase;

/**
 * @author Ernest KOUASSI <ernestkouassi02@gmail.com>
 *
 * @covers \Oka\PaginationBundle\DependencyInjection\Configuration
 */
class BundleWithoutConfigurationTest extends TestCase
{
    public function testThatAnApplicationBootsWithoutPaginationConfiguration(): void
    {
        $kernel = new MinimalKernel('test', true);
        $kernel->boot();

        try {
            $paginationManager = $kernel->getContainer()->get('oka_pagination.pagination_manager');

            $this->assertInstanceOf(PaginationManager::class, $paginationManager);
            $this->assertSame('orm', $paginationManager->getConfiguration(\stdClass::class)->getDBDriver());
        } finally {
            $kernel->shutdown();
        }
    }
}
