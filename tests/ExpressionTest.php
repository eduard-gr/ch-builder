<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use Trackpoint\ClickHouseBuilder\Enum\IntervalUnit;
use Trackpoint\ClickHouseBuilder\Enum\OrderByDirection;
use Trackpoint\ClickHouseBuilder\Enum\PatternOperator;
use Trackpoint\ClickHouseBuilder\Enum\WindowFrameDirection;
use Trackpoint\ClickHouseBuilder\Enum\WindowFrameMode;
use Trackpoint\ClickHouseBuilder\Exception\InvalidArgumentException;
use Trackpoint\ClickHouseBuilder\Expression as E;
use Trackpoint\ClickHouseBuilder\Node;
use Trackpoint\ClickHouseBuilder\Node\Expression\NumericConstant;
use Trackpoint\ClickHouseBuilder\Node\Expression\OperatorExpression;
use Trackpoint\ClickHouseBuilder\Node\FunctionCall;
use Trackpoint\ClickHouseBuilder\Node\OrderByElement;
use Trackpoint\ClickHouseBuilder\Node\WindowDefinition;
use Trackpoint\ClickHouseBuilder\Node\WindowFrameBound;
use Trackpoint\ClickHouseBuilder\Node\WindowFrameClause;
use Trackpoint\ClickHouseBuilder\Select;

class ExpressionTest extends SqlTestCase
{
    #[DataProvider('expressions')]
    public function testExpression(string $expected, Node $node): void
    {
        self::assertSql($expected, $node);
    }

    /**
     * @return iterable<string, array{string, Node}>
     */
    public static function expressions(): iterable
    {
        $a = E::column('a');
        $b = E::column('b');
        $c = E::column('c');

        // literals
        yield 'null' => ['NULL', E::literal(null)];
        yield 'true' => ['true', E::literal(true)];
        yield 'false' => ['false', E::literal(false)];
        yield 'integer' => ['42', E::literal(42)];
        yield 'negative integer' => ['-42', E::literal(-42)];
        yield 'float' => ['1.5', E::literal(1.5)];
        yield 'whole float' => ['2.0', E::literal(2.0)];
        yield 'infinity' => ['-inf', E::literal(-INF)];
        yield 'not a number' => ['nan', E::literal(NAN)];
        yield 'numeric text' => ['18446744073709551615', new NumericConstant('18446744073709551615')];
        yield 'string' => ["'text'", E::literal('text')];
        yield 'string escaping' => ["'it\\'s a \\\\ and\\nnew line\\t'", E::literal("it's a \\ and\nnew line\t")];
        yield 'array of values' => ["[1, 'two', NULL]", E::literal([1, 'two', null])];
        yield 'nested array' => ['[[1, 2], [3]]', E::literal([[1, 2], [3]])];

        // names
        yield 'column' => ['a', $a];
        yield 'qualified column' => ['t.a', E::column('t', 'a')];
        yield 'database, table and column' => ['db.t.a', E::column('db', 't', 'a')];
        yield 'name that needs quotes' => ['`my column`.`a.b`', E::column('my column', 'a.b')];
        yield 'name with a backtick' => ['`a\\`b`', E::column('a`b')];
        yield 'name that is a keyword' => ['t.`from`', E::column('t', 'from')];
        yield 'name that begins with a digit' => ['`1a`', E::column('1a')];
        yield 'parameter' => ['{BEGIN:DateTime64}', E::parameter('BEGIN', 'DateTime64')];
        yield 'parameter of an array type' => ['{ASSET_ID:Array(Int16)}', E::parameter('ASSET_ID', 'Array(Int16)')];

        // operators and parentheses
        yield 'comparison' => ['a = b', E::equals($a, $b)];
        yield 'comparison with a literal' => ["a != 'x'", E::notEquals($a, 'x')];
        yield 'comparisons' => [
            'a > 1 AND a >= 2 AND a < 3 AND a <= 4',
            E::and(E::greater($a, 1), E::greaterOrEquals($a, 2), E::less($a, 3), E::lessOrEquals($a, 4)),
        ];
        yield 'multiplication binds tighter' => ['a + b * c', E::operator('+', $a, E::operator('*', $b, $c))];
        yield 'addition inside multiplication' => ['(a + b) * c', E::operator('*', E::operator('+', $a, $b), $c)];
        yield 'left associative' => ['a - b - c', E::operator('-', E::operator('-', $a, $b), $c)];
        yield 'right operand of the same precedence' => ['a - (b - c)', E::operator('-', $a, E::operator('-', $b, $c))];
        yield 'comparison of comparisons' => ['(a = b) = (b = c)', E::equals(E::equals($a, $b), E::equals($b, $c))];
        yield 'concatenation' => ["a || '-' || b", E::operator('||', E::operator('||', $a, '-'), $b)];
        yield 'word operator' => ['a DIV 2', E::operator('div', $a, 2)];
        yield 'unary minus' => ['-a', E::negate($a)];
        yield 'unary minus of a sum' => ['-(a + b)', E::negate(E::operator('+', $a, $b))];
        yield 'double minus is not a comment' => ['-(-a)', E::negate(E::negate($a))];
        yield 'minus of a negative number' => ['-(-1)', E::negate(-1)];
        yield 'subtraction of a negative number' => ['a - -1', E::operator('-', $a, -1)];

        // logic
        yield 'and' => ['a AND b', E::and($a, $b)];
        yield 'or inside and' => ['(a OR b) AND c', E::and(E::or($a, $b), $c)];
        yield 'and inside or' => ['a AND b OR c', E::or(E::and($a, $b), $c)];
        yield 'and inside and' => ['a AND b AND c', E::and(E::and($a, $b), $c)];
        yield 'not' => ['NOT a', E::not($a)];
        yield 'not of a comparison' => ['NOT a = b', E::not(E::equals($a, $b))];
        yield 'not of an or' => ['NOT (a OR b)', E::not(E::or($a, $b))];
        yield 'comparison with a negation' => ['(NOT a) = b', E::equals(E::not($a), $b)];

        // predicates
        yield 'is null' => ['a IS NULL', E::isNull($a)];
        yield 'is not null' => ['a IS NOT NULL', E::isNotNull($a)];
        yield 'is null of a comparison' => ['(a = b) IS NULL', E::isNull(E::equals($a, $b))];
        yield 'is null of a sum' => ['a + b IS NULL', E::isNull(E::operator('+', $a, $b))];
        yield 'in a list of values' => ["a IN (1, 'x')", E::in($a, [1, 'x'])];
        yield 'in one value' => ['a IN (1)', E::in($a, [1])];
        yield 'not in an array' => ['a NOT IN [1, 2]', E::in($a, E::array(1, 2), not: true)];
        yield 'in a parameter' => ['a IN {IDS:Array(Int16)}', E::in($a, E::parameter('IDS', 'Array(Int16)'))];
        yield 'global in a subquery' => [
            'a GLOBAL IN (SELECT b FROM t)',
            E::in($a, self::selectFrom('b', 't'), global: true),
        ];
        yield 'in a table' => ['a IN db.t', E::in($a, E::column('db', 't'))];
        yield 'between' => ['a BETWEEN 1 AND b + 1', E::between($a, 1, E::operator('+', $b, 1))];
        yield 'not between' => ['a NOT BETWEEN 1 AND 2', E::between($a, 1, 2, not: true)];
        yield 'between in a condition' => ['a BETWEEN 1 AND 2 AND b', E::and(E::between($a, 1, 2), $b)];
        yield 'between of comparisons' => ['(a = b) BETWEEN 0 AND 1', E::between(E::equals($a, $b), 0, 1)];
        yield 'like' => ["a LIKE 'x%'", E::like($a, 'x%')];
        yield 'not ilike' => ["a NOT ILIKE 'x%'", E::like($a, 'x%', PatternOperator::NotILike)];

        // constructions
        yield 'case' => [
            "CASE WHEN a > 1 THEN 'many' WHEN a = 1 THEN 'one' ELSE 'none' END",
            E::case([[E::greater($a, 1), 'many'], [E::equals($a, 1), 'one']], 'none'),
        ];
        yield 'case with an argument' => ["CASE a WHEN 1 THEN 'one' END", E::case([[1, 'one']], argument: $a)];
        yield 'cast' => ['CAST(a AS Nullable(Int32))', E::cast($a, 'Nullable(Int32)')];
        yield 'cast operator' => ['a::Int32', E::cast($a, 'Int32', operator: true)];
        yield 'cast operator of a sum' => ['(a + b)::Int32', E::cast(E::operator('+', $a, $b), 'Int32', operator: true)];
        yield 'interval' => ['now() - INTERVAL 1 DAY', E::operator('-', E::call('now'), E::interval(1, IntervalUnit::Day))];
        yield 'interval of an expression' => ['INTERVAL (a + 1) HOUR', E::interval(E::operator('+', $a, 1), IntervalUnit::Hour)];
        yield 'tuple' => ['(a, 1)', E::tuple($a, 1)];
        yield 'tuple of one element' => ['tuple(a)', E::tuple($a)];
        yield 'array' => ['[a, b]', E::array($a, $b)];
        yield 'empty array' => ['[]', E::array()];
        yield 'element of a tuple' => ['scope.1', E::tupleElement(E::column('scope'), 1)];
        yield 'named element of a tuple' => ['t.a.name', E::tupleElement(E::column('t', 'a'), 'name')];
        yield 'element of a tuple literal' => ['(a, b).2', E::tupleElement(E::tuple($a, $b), 2)];
        yield 'element of a number' => ['(1).1', E::tupleElement(new NumericConstant(1), 1)];
        yield 'element of an array' => ['a[1]', E::subscript($a, 1)];
        yield 'element of a map' => ["a['key']", E::subscript($a, 'key')];
        yield 'element of a sum' => ['(a + b)[1]', E::subscript(E::operator('+', $a, $b), 1)];
        yield 'scalar subquery' => ['(SELECT b FROM t)', E::subquery(self::selectFrom('b', 't'))];
        yield 'exists' => ['EXISTS (SELECT b FROM t)', E::exists(self::selectFrom('b', 't'))];
        yield 'alias' => ['a + 1 AS next', E::alias(E::operator('+', $a, 1), 'next')];
        yield 'alias inside an expression' => ['(a + 1 AS next) * 2', E::operator('*', E::alias(E::operator('+', $a, 1), 'next'), 2)];
        yield 'alias that needs quotes' => ['a AS `order`', E::alias($a, 'order')];

        // functions
        yield 'function without arguments' => ['now()', E::call('now')];
        yield 'function' => ["dictGet(osm.address, 'address', lb.osm_id)", E::call('dictGet', E::column('osm', 'address'), 'address', E::column('lb', 'osm_id'))];
        yield 'nested functions' => ['if(a > now(), b, c)', E::call('if', E::greater($a, E::call('now')), $b, $c)];
        yield 'parametric aggregate' => ['quantile(0.9)(a)', new FunctionCall('quantile', [$a], [0.9])];
        yield 'aggregate of distinct values' => ['count(DISTINCT a)', new FunctionCall('count', [$a], distinct: true)];
        yield 'count of rows' => ['count(*)', E::call('count', E::star())];
        yield 'aggregate with a filter' => ['sum(a) FILTER (WHERE b > 0)', new FunctionCall('sum', [$a], filter: E::greater($b, 0))];
        yield 'lambda' => ['arrayMap(x -> x * 2, a)', E::call('arrayMap', E::lambda('x', E::operator('*', E::column('x'), 2)), $a)];
        yield 'lambda of two arguments' => [
            'arrayMap((x, y) -> x + y, a, b)',
            E::call('arrayMap', E::lambda(['x', 'y'], E::operator('+', E::column('x'), E::column('y'))), $a, $b),
        ];
        yield 'window function over a named window' => ['row_number() OVER w', new FunctionCall('row_number', over: new WindowDefinition(refName: 'w'))];
        yield 'window function' => [
            'sum(a) OVER (PARTITION BY b ORDER BY c DESC ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW)',
            new FunctionCall('sum', [$a], over: new WindowDefinition(
                partition: [$b],
                order: [new OrderByElement($c, OrderByDirection::Desc)],
                frame: new WindowFrameClause(
                    WindowFrameMode::Rows,
                    new WindowFrameBound(WindowFrameDirection::Preceding),
                    new WindowFrameBound(WindowFrameDirection::CurrentRow)
                )
            )),
        ];
        yield 'window frame with an offset' => [
            'avg(a) OVER (ORDER BY b RANGE 3 PRECEDING)',
            new FunctionCall('avg', [$a], over: new WindowDefinition(
                order: [$b],
                frame: new WindowFrameClause(WindowFrameMode::Range, new WindowFrameBound(WindowFrameDirection::Preceding, E::literal(3)))
            )),
        ];
        yield 'window function over an empty window' => ['count() OVER ()', new FunctionCall('count', over: new WindowDefinition())];
    }

    private static function selectFrom(string $column, string $table): Select
    {
        $select = new Select([E::column($column)]);
        $select->from[] = E::table($table);

        return $select;
    }

    public function testUnknownOperatorIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new OperatorExpression('^', E::column('a'), E::column('b'));
    }

    public function testNumericTextIsChecked(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new NumericConstant('1; DROP TABLE t');
    }

    public function testParameterNameIsChecked(): void
    {
        $this->expectException(InvalidArgumentException::class);
        E::parameter('a b', 'Int32');
    }

    public function testValueThatIsNotALiteralIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        E::literal(new \stdClass());
    }
}
