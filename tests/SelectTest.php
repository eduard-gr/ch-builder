<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Tests;

use Trackpoint\ClickHouseBuilder\Enum\CubeOrRollup;
use Trackpoint\ClickHouseBuilder\Enum\NullsOrder;
use Trackpoint\ClickHouseBuilder\Enum\OrderByDirection;
use Trackpoint\ClickHouseBuilder\Enum\OutfileMode;
use Trackpoint\ClickHouseBuilder\Exception\InvalidArgumentException;
use Trackpoint\ClickHouseBuilder\Expression as E;
use Trackpoint\ClickHouseBuilder\Node\ApplyModifier;
use Trackpoint\ClickHouseBuilder\Node\ColumnsMatcher;
use Trackpoint\ClickHouseBuilder\Node\CubeOrRollupClause;
use Trackpoint\ClickHouseBuilder\Node\ExceptModifier;
use Trackpoint\ClickHouseBuilder\Node\GroupingSetsClause;
use Trackpoint\ClickHouseBuilder\Node\InterpolateElement;
use Trackpoint\ClickHouseBuilder\Node\IntoOutfileClause;
use Trackpoint\ClickHouseBuilder\Node\LimitByClause;
use Trackpoint\ClickHouseBuilder\Node\OrderByElement;
use Trackpoint\ClickHouseBuilder\Node\ReplaceModifier;
use Trackpoint\ClickHouseBuilder\Node\Star;
use Trackpoint\ClickHouseBuilder\Node\TargetElement;
use Trackpoint\ClickHouseBuilder\Node\WindowDefinition;
use Trackpoint\ClickHouseBuilder\Node\WithFillClause;
use Trackpoint\ClickHouseBuilder\Select;

class SelectTest extends SqlTestCase
{
    private static function select(): Select
    {
        $select = new Select([E::column('a')]);
        $select->from[] = E::table('t');

        return $select;
    }

    public function testSelectWithoutFrom(): void
    {
        self::assertSql('SELECT 1', new Select([E::literal(1)]));
    }

    public function testEmptyListIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        self::sql(new Select());
    }

    public function testTargetList(): void
    {
        $select = new Select([
            E::column('a'),
            new TargetElement(E::column('b'), 'renamed'),
            E::alias(E::call('count'), 'rows'),
        ]);
        $select->list[] = E::star('t');

        self::assertSql('SELECT a, b AS renamed, count() AS rows, t.*', $select);
    }

    public function testListIsReplacedByAssignment(): void
    {
        $select = self::select();
        $select->list = [E::column('b'), E::column('c')];

        self::assertSql('SELECT b, c FROM t', $select);
    }

    public function testColumnModifiers(): void
    {
        $select = new Select([
            new Star(modifiers: [
                new ReplaceModifier([E::alias(E::operator('+', E::column('i'), 1), 'i')]),
                new ExceptModifier('j', 'k'),
                new ApplyModifier(E::column('sum')),
            ]),
            new ColumnsMatcher('^a', [new ApplyModifier(E::lambda('x', E::call('toString', E::column('x'))))]),
            new Star(['t'], like: 'a%', caseInsensitive: true),
        ]);

        self::assertSql(
            "SELECT * REPLACE(i + 1 AS i) EXCEPT (j, k) APPLY(sum), COLUMNS('^a') APPLY(x -> toString(x)), t.* ILIKE 'a%'",
            $select
        );
    }

    public function testDistinct(): void
    {
        $select = self::select();
        $select->distinct = true;
        self::assertSql('SELECT DISTINCT a FROM t', $select);

        $select->distinct = [E::column('b'), E::column('c')];
        self::assertSql('SELECT DISTINCT ON (b, c) a FROM t', $select);

        $select->distinct = false;
        self::assertSql('SELECT a FROM t', $select);
    }

    public function testWith(): void
    {
        $inner = new Select([E::star()]);
        $inner->from[] = E::table('source');

        $select = self::select();
        $select->from->replace([E::table('data')]);
        $select->with[] = E::cte('data', $inner);
        $select->with[] = E::alias(E::literal(10), 'threshold');
        $select->with[] = E::alias(E::subquery(new Select([E::call('max', E::column('a'))])), 'top');

        self::assertSql(
            'WITH data AS (SELECT * FROM source), 10 AS threshold, (SELECT max(a)) AS top SELECT a FROM data',
            $select
        );
    }

    public function testRecursiveAndMaterializedWith(): void
    {
        $select = self::select();
        $select->with[] = E::cte('r', new Select([E::literal(1)]), materialized: true);
        $select->with->recursive = true;

        self::assertSql('WITH RECURSIVE r AS MATERIALIZED (SELECT 1) SELECT a FROM t', $select);
    }

    public function testConditions(): void
    {
        $select = self::select();
        $select->prewhere->and(E::equals(E::column('p'), 1));
        $select->where->and(E::greater(E::column('a'), 1))->and(E::less(E::column('a'), 5));
        $select->group[] = E::column('a');
        $select->having->and(E::greater(E::call('count'), 2));
        $select->qualify->and(E::equals(E::column('n'), 1));

        self::assertSql(
            'SELECT a FROM t PREWHERE p = 1 WHERE a > 1 AND a < 5 GROUP BY a HAVING count() > 2 QUALIFY n = 1',
            $select
        );
    }

    public function testConditionHelpers(): void
    {
        $select = self::select();
        $select->where->and(E::column('x'))->or(E::column('y'))->and(E::column('z'));
        self::assertSql('SELECT a FROM t WHERE (x OR y) AND z', $select);

        $select->where->setCondition(null);
        self::assertSql('SELECT a FROM t', $select);

        $select->where->or(E::column('x'))->or(E::column('y'))->or(E::column('z'));
        self::assertSql('SELECT a FROM t WHERE x OR y OR z', $select);
    }

    public function testGroupBy(): void
    {
        $select = self::select();
        $select->group->merge([E::column('a'), E::column('b')]);
        $select->group->with = CubeOrRollup::Rollup;
        $select->group->withTotals = true;
        self::assertSql('SELECT a FROM t GROUP BY a, b WITH ROLLUP WITH TOTALS', $select);

        $select->group->with = null;
        $select->group->withTotals = false;
        $select->group->replace([new CubeOrRollupClause([E::column('a'), E::column('b')], CubeOrRollup::Cube)]);
        self::assertSql('SELECT a FROM t GROUP BY CUBE(a, b)', $select);

        $select->group->replace([new CubeOrRollupClause([E::column('a'), E::column('b')])]);
        self::assertSql('SELECT a FROM t GROUP BY ROLLUP(a, b)', $select);

        $select->group->replace([new GroupingSetsClause([[E::column('a'), E::column('b')], [E::column('a')], []])]);
        self::assertSql('SELECT a FROM t GROUP BY GROUPING SETS ((a, b), (a), ())', $select);

        $select->group->all = true;
        self::assertSql('SELECT a FROM t GROUP BY ALL', $select);
    }

    public function testGroupingSetsNextToAnExpressionAreRefused(): void
    {
        $select = self::select();
        $select->group->merge([E::column('a'), new GroupingSetsClause([[E::column('b')]])]);

        $this->expectException(InvalidArgumentException::class);
        self::sql($select);
    }

    public function testWindow(): void
    {
        $select = self::select();
        $select->window[] = new WindowDefinition('w', partition: [E::column('a')], order: [E::column('b')]);
        $select->window[] = new WindowDefinition('v', refName: 'w');

        self::assertSql('SELECT a FROM t WINDOW w AS (PARTITION BY a ORDER BY b), v AS (w)', $select);
    }

    public function testOrderBy(): void
    {
        $select = self::select();
        $select->order[] = E::column('a');
        $select->order[] = new OrderByElement(E::column('b'), OrderByDirection::Desc, NullsOrder::Last, 'en');
        self::assertSql("SELECT a FROM t ORDER BY a, b DESC NULLS LAST COLLATE 'en'", $select);
    }

    public function testOrderByWithFill(): void
    {
        $select = self::select();
        $select->order[] = new OrderByElement(
            E::column('a'),
            OrderByDirection::Asc,
            fill: new WithFillClause(E::literal(1), E::literal(10), E::literal(2), E::literal(3))
        );
        $select->order->interpolate = [new InterpolateElement('b', E::operator('+', E::column('b'), 1)), 'c'];
        self::assertSql(
            'SELECT a FROM t ORDER BY a ASC WITH FILL FROM 1 TO 10 STEP 2 STALENESS 3 INTERPOLATE (b AS b + 1, c)',
            $select
        );

        $select->order->replace([new OrderByElement(E::column('a'), fill: new WithFillClause())]);
        $select->order->interpolate = [];
        self::assertSql('SELECT a FROM t ORDER BY a WITH FILL INTERPOLATE', $select);
    }

    public function testOrderByAll(): void
    {
        $select = self::select();
        $select->order->all = true;
        $select->order->allDirection = OrderByDirection::Desc;

        self::assertSql('SELECT a FROM t ORDER BY ALL DESC', $select);
    }

    public function testLimit(): void
    {
        $select = self::select();
        $select->limit = 10;
        self::assertSql('SELECT a FROM t LIMIT 10', $select);

        $select->offset = 20;
        self::assertSql('SELECT a FROM t LIMIT 10 OFFSET 20', $select);

        $select->limitWithTies = true;
        $select->order[] = E::column('a');
        self::assertSql('SELECT a FROM t ORDER BY a LIMIT 20, 10 WITH TIES', $select);

        $select->offset = null;
        self::assertSql('SELECT a FROM t ORDER BY a LIMIT 10 WITH TIES', $select);

        $select->limitWithTies = false;
        $select->order->replace([]);
        $select->limit = E::parameter('LIMIT', 'UInt32');
        self::assertSql('SELECT a FROM t LIMIT {LIMIT:UInt32}', $select);

        $select->limit = null;
        $select->offset = 5;
        self::assertSql('SELECT a FROM t OFFSET 5', $select);
    }

    public function testFetchSyntax(): void
    {
        $select = self::select();
        $select->order[] = E::column('a');
        $select->fetchSyntax = true;
        $select->limit = 3;
        $select->offset = 1;
        self::assertSql('SELECT a FROM t ORDER BY a OFFSET 1 ROWS FETCH FIRST 3 ROWS ONLY', $select);

        $select->limitWithTies = true;
        $select->offset = null;
        self::assertSql('SELECT a FROM t ORDER BY a OFFSET 0 ROWS FETCH FIRST 3 ROWS WITH TIES', $select);

        $select->limit = null;
        $select->offset = 5;
        self::assertSql('SELECT a FROM t ORDER BY a OFFSET 5 ROWS', $select);
    }

    public function testLimitBy(): void
    {
        $select = self::select();
        $select->limitBy = new LimitByClause(2, [E::column('a'), E::column('b')], 1);
        $select->limit = 100;
        self::assertSql('SELECT a FROM t LIMIT 2 OFFSET 1 BY a, b LIMIT 100', $select);

        $select->limitBy = new LimitByClause(1, all: true);
        self::assertSql('SELECT a FROM t LIMIT 1 BY ALL LIMIT 100', $select);

        $select->limitBy = null;
        self::assertSql('SELECT a FROM t LIMIT 100', $select);
    }

    public function testSettingsOutfileAndFormat(): void
    {
        $select = self::select();
        $select->settings->set('max_threads', 1)->set('join_algorithm', 'hash')->set('max_threads', 2);
        $select->intoOutfile = new IntoOutfileClause('/tmp/out.csv.gz', true, OutfileMode::Truncate, 'gzip', 9);
        $select->format = 'CSV';

        self::assertSql(
            "SELECT a FROM t SETTINGS max_threads = 2, join_algorithm = 'hash'"
            . " INTO OUTFILE '/tmp/out.csv.gz' TRUNCATE AND STDOUT COMPRESSION 'gzip' LEVEL 9 FORMAT CSV",
            $select
        );
    }

    public function testFormatNameIsChecked(): void
    {
        $select = self::select();
        $select->format = 'CSV; DROP TABLE t';

        $this->expectException(InvalidArgumentException::class);
        self::sql($select);
    }

    public function testClauseOrder(): void
    {
        $select = self::select();
        $select->limit = 1;
        $select->order[] = E::column('a');
        $select->qualify->and(E::column('q'));
        $select->window[] = new WindowDefinition('w');
        $select->having->and(E::column('h'));
        $select->group[] = E::column('a');
        $select->where->and(E::column('w'));
        $select->prewhere->and(E::column('p'));
        $select->with[] = E::alias(1, 'one');
        $select->limitBy = new LimitByClause(1, [E::column('a')]);
        $select->settings->set('max_threads', 1);
        $select->format = 'JSON';

        self::assertSql(
            'WITH 1 AS one SELECT a FROM t PREWHERE p WHERE w GROUP BY a HAVING h WINDOW w AS () QUALIFY q'
            . ' ORDER BY a LIMIT 1 BY a LIMIT 1 SETTINGS max_threads = 1 FORMAT JSON',
            $select
        );
    }
}
