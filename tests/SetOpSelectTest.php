<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Tests;

use Trackpoint\ClickHouseBuilder\Expression as E;
use Trackpoint\ClickHouseBuilder\Node\From\Subselect;
use Trackpoint\ClickHouseBuilder\Select;
use Trackpoint\ClickHouseBuilder\SetOpSelect;

class SetOpSelectTest extends SqlTestCase
{
    private static function select(int $value): Select
    {
        return new Select([E::literal($value)]);
    }

    public function testOperators(): void
    {
        self::assertSql('SELECT 1 UNION ALL SELECT 2', self::select(1)->union(self::select(2)));
        self::assertSql('SELECT 1 UNION DISTINCT SELECT 2', self::select(1)->union(self::select(2), true));
        self::assertSql('SELECT 1 UNION SELECT 2', self::select(1)->union(self::select(2), null));
        self::assertSql('SELECT 1 INTERSECT SELECT 2', self::select(1)->intersect(self::select(2)));
        self::assertSql('SELECT 1 INTERSECT DISTINCT SELECT 2', self::select(1)->intersect(self::select(2), true));
        self::assertSql('SELECT 1 EXCEPT SELECT 2', self::select(1)->except(self::select(2)));
        self::assertSql('SELECT 1 EXCEPT DISTINCT SELECT 2', self::select(1)->except(self::select(2), true));
    }

    public function testChainIsLeftAssociative(): void
    {
        self::assertSql(
            'SELECT 1 UNION ALL SELECT 2 EXCEPT SELECT 3',
            self::select(1)->union(self::select(2))->except(self::select(3))
        );
    }

    public function testRightOperandOfTheSamePrecedenceIsParenthesized(): void
    {
        self::assertSql(
            'SELECT 1 EXCEPT (SELECT 2 UNION ALL SELECT 3)',
            self::select(1)->except(self::select(2)->union(self::select(3)))
        );
    }

    public function testIntersectBindsTighter(): void
    {
        self::assertSql(
            'SELECT 1 UNION ALL SELECT 2 INTERSECT SELECT 3',
            self::select(1)->union(self::select(2)->intersect(self::select(3)))
        );
        self::assertSql(
            '(SELECT 1 UNION ALL SELECT 2) INTERSECT SELECT 3',
            self::select(1)->union(self::select(2))->intersect(self::select(3))
        );
    }

    public function testClosingClauses(): void
    {
        $union = self::select(1)->union(self::select(2));
        $union->settings->set('max_threads', 1);
        $union->format = 'JSON';

        self::assertSql('SELECT 1 UNION ALL SELECT 2 SETTINGS max_threads = 1 FORMAT JSON', $union);
    }

    public function testSetOperationTakesThePlaceOfASubquery(): void
    {
        $inner = self::select(1);
        $outer = new Select([E::star()]);
        $outer->from[] = E::subselect($inner, 's');

        $subselect = $outer->from[0];
        self::assertInstanceOf(Subselect::class, $subselect);
        $union = $subselect->statement->union(self::select(2));

        self::assertInstanceOf(SetOpSelect::class, $subselect->statement);
        self::assertSame($union, $subselect->statement);
        self::assertSql('SELECT * FROM (SELECT 1 UNION ALL SELECT 2) AS s', $outer);
    }

    public function testFormatted(): void
    {
        self::assertFormattedSql(
            <<<SQL
            SELECT 1
            EXCEPT
            (
                SELECT 2
                UNION ALL
                SELECT 3
            )
            SQL,
            self::select(1)->except(self::select(2)->union(self::select(3)))
        );
    }
}
