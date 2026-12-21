<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Tests\Pagination\FilterExpression;

use Oka\PaginationBundle\Exception\ObjectManagerNotSupportedException;
use Oka\PaginationBundle\Pagination\FilterExpression\DBAL\EqualFilterExpression;
use Oka\PaginationBundle\Pagination\FilterExpression\FilterExpressionHandler;
use PHPUnit\Framework\TestCase;

/**
 * @author Ernest KOUASSI <ernestkouassi02@gmail.com>
 *
 * @covers \Oka\PaginationBundle\Pagination\FilterExpression\FilterExpressionHandler
 */
class FilterExpressionHandlerTest extends TestCase
{
    public function testThatAnUnsupportedQueryBuilderIsRejected(): void
    {
        $this->expectException(ObjectManagerNotSupportedException::class);

        (new FilterExpressionHandler([new EqualFilterExpression()]))->evaluate(new \stdClass(), 'field', 'eq(1)', 'int');
    }

    public function testThatAnExpressionIsRejectedWithAnUnsupportedQueryBuilder(): void
    {
        $this->expectException(ObjectManagerNotSupportedException::class);

        (new EqualFilterExpression())->evaluate(new \stdClass(), 'field', 'eq(1)', 'int');
    }
}
