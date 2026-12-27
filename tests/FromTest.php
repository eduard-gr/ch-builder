<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Tests;

use Trackpoint\ClickHouseBuilder\Enum\JoinStrictness;
use Trackpoint\ClickHouseBuilder\Enum\JoinType;
use Trackpoint\ClickHouseBuilder\Exception\InvalidArgumentException;
use Trackpoint\ClickHouseBuilder\Expression as E;
use Trackpoint\ClickHouseBuilder\Node\From\FromElement;
use Trackpoint\ClickHouseBuilder\Node\From\JoinExpression;
use Trackpoint\ClickHouseBuilder\Node\From\SampleClause;
use Trackpoint\ClickHouseBuilder\Node\From\TableReference;
use Trackpoint\ClickHouseBuilder\Select;

class FromTest extends SqlTestCase
{
    private static function from(FromElement ...$elements): Select
    {
        $select = new Select([E::star()]);
        $select->from->merge($elements);

        return $select;
    }

    public function testTable(): void
    {
        self::assertSql('SELECT * FROM t', self::from(E::table('t')));
        self::assertSql('SELECT * FROM db.t AS x', self::from(E::table(['db', 't'], 'x')));
        self::assertSql('SELECT * FROM `my db`.`t.1`', self::from(E::table(['my db', 't.1'])));
    }

    public function testFinalStandsAfterTheAlias(): void
    {
        self::assertSql(
            'SELECT * FROM telemetry.movement_duration AS md FINAL',
            self::from(E::table(['telemetry', 'movement_duration'], 'md', final: true))
        );
    }

    public function testSample(): void
    {
        self::assertSql(
            'SELECT * FROM t SAMPLE 0.1',
            self::from(new TableReference('t', sample: new SampleClause(E::literal(0.1))))
        );
        self::assertSql(
            'SELECT * FROM t AS x FINAL SAMPLE 1 / 10 OFFSET 1 / 2',
            self::from(new TableReference('t', 'x', true, new SampleClause(E::operator('/', 1, 10), E::operator('/', 1, 2))))
        );
    }

    public function testSubqueryAndTableFunction(): void
    {
        self::assertSql(
            'SELECT * FROM (SELECT * FROM t) AS s, numbers(10) AS n',
            self::from(E::subselect(self::from(E::table('t')), 's'), E::tableFunction('numbers', [10], 'n'))
        );
    }

    public function testJoinTakesThePlaceOfTheElement(): void
    {
        $select = self::from(E::table('a'));
        $join = $select->from[0]->join(E::table('b'), on: E::equals(E::column('a', 'id'), E::column('b', 'id')));

        self::assertSame($join, $select->from[0]);
        self::assertSame($select->from, $join->getParentNode());
        self::assertSql('SELECT * FROM a INNER JOIN b ON a.id = b.id', $select);

        $select->from[0]->join(E::table('c'), JoinType::Left, using: ['id', 'day']);
        self::assertSql('SELECT * FROM a INNER JOIN b ON a.id = b.id LEFT JOIN c USING (id, day)', $select);
    }

    public function testJoinKinds(): void
    {
        $on = E::equals(E::column('a', 'id'), E::column('b', 'id'));
        $join = static fn (JoinType $type, ?JoinStrictness $strictness = null, bool $global = false): Select => self::from(
            new JoinExpression(E::table('a'), E::table('b'), $type, $strictness, $global, $on)
        );

        self::assertSql('SELECT * FROM a RIGHT JOIN b ON a.id = b.id', $join(JoinType::Right));
        self::assertSql('SELECT * FROM a FULL JOIN b ON a.id = b.id', $join(JoinType::Full));
        self::assertSql('SELECT * FROM a ANY LEFT JOIN b ON a.id = b.id', $join(JoinType::Left, JoinStrictness::Any));
        self::assertSql('SELECT * FROM a ALL INNER JOIN b ON a.id = b.id', $join(JoinType::Inner, JoinStrictness::All));
        self::assertSql('SELECT * FROM a ASOF LEFT JOIN b ON a.id = b.id', $join(JoinType::Left, JoinStrictness::Asof));
        self::assertSql('SELECT * FROM a LEFT SEMI JOIN b ON a.id = b.id', $join(JoinType::Left, JoinStrictness::Semi));
        self::assertSql('SELECT * FROM a RIGHT ANTI JOIN b ON a.id = b.id', $join(JoinType::Right, JoinStrictness::Anti));
        self::assertSql('SELECT * FROM a GLOBAL ANY LEFT JOIN b ON a.id = b.id', $join(JoinType::Left, JoinStrictness::Any, true));
    }

    public function testCrossAndPasteJoin(): void
    {
        self::assertSql('SELECT * FROM a CROSS JOIN b', self::from(E::table('a')->join(E::table('b'), JoinType::Cross)));
        self::assertSql('SELECT * FROM a PASTE JOIN b', self::from(E::table('a')->join(E::table('b'), JoinType::Paste)));
    }

    public function testCrossJoinWithConditionIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        self::sql(self::from(E::table('a')->join(E::table('b'), JoinType::Cross, E::literal(true))));
    }

    public function testJoinWithOnAndUsingIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        self::sql(self::from(E::table('a')->join(E::table('b'), on: E::literal(true), using: ['id'])));
    }

    public function testJoinOnTheRightSideIsParenthesized(): void
    {
        $right = E::table('b')->join(E::table('c'), using: ['id']);

        self::assertSql(
            'SELECT * FROM a INNER JOIN (b INNER JOIN c USING (id)) USING (id)',
            self::from(E::table('a')->join($right, using: ['id']))
        );
    }

    public function testArrayJoin(): void
    {
        $select = self::from(E::table('t'));
        $select->from[0]->arrayJoin([E::alias(E::column('arr'), 'a'), E::alias(E::call('arrayEnumerate', E::column('arr')), 'num')]);
        self::assertSql('SELECT * FROM t ARRAY JOIN arr AS a, arrayEnumerate(arr) AS num', $select);

        $select->from[0]->join(E::table('u'), using: ['id']);
        self::assertSql(
            'SELECT * FROM t ARRAY JOIN arr AS a, arrayEnumerate(arr) AS num INNER JOIN u USING (id)',
            $select
        );

        self::assertSql(
            'SELECT * FROM t LEFT ARRAY JOIN [1, 2] AS x',
            self::from(E::table('t')->arrayJoin([E::alias(E::array(1, 2), 'x')], leftJoin: true))
        );
    }
}
