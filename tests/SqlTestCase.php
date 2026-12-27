<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Tests;

use PHPUnit\Framework\TestCase;
use Trackpoint\ClickHouseBuilder\Node;
use Trackpoint\ClickHouseBuilder\SqlBuilderWalker;

abstract class SqlTestCase extends TestCase
{
    /**
     * The node written in one line
     */
    protected static function sql(Node $node): string
    {
        return $node->dispatch(SqlBuilderWalker::compact());
    }

    protected static function assertSql(string $expected, Node $node): void
    {
        self::assertSame($expected, self::sql($node));
    }

    /**
     * The node written with line breaks and indentation
     */
    protected static function assertFormattedSql(string $expected, Node $node, int $wrap = 100): void
    {
        self::assertSame($expected, $node->dispatch(new SqlBuilderWalker(['wrap' => $wrap])));
    }
}
