<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder;

use Trackpoint\ClickHouseBuilder\Enum\IntervalUnit;
use Trackpoint\ClickHouseBuilder\Enum\LogicalOperator;
use Trackpoint\ClickHouseBuilder\Enum\PatternOperator;
use Trackpoint\ClickHouseBuilder\Node\ColumnReference;
use Trackpoint\ClickHouseBuilder\Node\CommonTableExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\AliasedExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\ArrayExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\BetweenExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\CaseExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\CastExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\Constant;
use Trackpoint\ClickHouseBuilder\Node\Expression\ExistsExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\InExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\IntervalExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\IsNullExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\LambdaExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\LogicalExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\NotExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\OperatorExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\Parameter;
use Trackpoint\ClickHouseBuilder\Node\Expression\PatternMatchingExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\SubscriptExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\SubselectExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\TupleElementExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\TupleExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\WhenExpression;
use Trackpoint\ClickHouseBuilder\Node\From\Subselect;
use Trackpoint\ClickHouseBuilder\Node\From\TableFunction;
use Trackpoint\ClickHouseBuilder\Node\From\TableReference;
use Trackpoint\ClickHouseBuilder\Node\FunctionCall;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;
use Trackpoint\ClickHouseBuilder\Node\Star;

/**
 * Short ways to create nodes. Nothing here parses SQL: a string is never read as an expression.
 *
 * Where an operand is `mixed`, an expression is taken as it is and a PHP value becomes a literal:
 * a string is a string literal, never a column. A column is always Expression::column().
 */
final class Expression
{
    private function __construct()
    {
    }

    /**
     * column('a'), column('t', 'a'): every argument is one part of the name
     */
    public static function column(string ...$parts): ColumnReference
    {
        return new ColumnReference(...$parts);
    }

    /**
     * star() is *, star('t') is t.*
     */
    public static function star(string ...$qualifier): Star
    {
        return new Star(\array_values($qualifier));
    }

    /**
     * A literal of a PHP value: null, bool, int, float, string, or an array of them
     */
    public static function literal(mixed $value): ScalarExpression
    {
        return Constant::fromValue($value);
    }

    /**
     * A query parameter: {name:Type}
     */
    public static function parameter(string $name, string $type): Parameter
    {
        return new Parameter($name, $type);
    }

    public static function call(string $name, mixed ...$arguments): FunctionCall
    {
        return new FunctionCall($name, \array_values($arguments));
    }

    public static function alias(mixed $expression, string $alias): AliasedExpression
    {
        return new AliasedExpression(Constant::fromValue($expression), $alias);
    }

    public static function and(ScalarExpression ...$terms): LogicalExpression
    {
        return new LogicalExpression(LogicalOperator::And, $terms);
    }

    public static function or(ScalarExpression ...$terms): LogicalExpression
    {
        return new LogicalExpression(LogicalOperator::Or, $terms);
    }

    public static function not(ScalarExpression $argument): NotExpression
    {
        return new NotExpression($argument);
    }

    /**
     * A binary operator: =, !=, <, <=, >, >=, <=>, ||, +, -, *, /, %, DIV, MOD
     */
    public static function operator(string $operator, mixed $left, mixed $right): OperatorExpression
    {
        return new OperatorExpression($operator, Constant::fromValue($left), Constant::fromValue($right));
    }

    public static function negate(mixed $argument): OperatorExpression
    {
        return new OperatorExpression('-', null, Constant::fromValue($argument));
    }

    public static function equals(mixed $left, mixed $right): OperatorExpression
    {
        return self::operator('=', $left, $right);
    }

    public static function notEquals(mixed $left, mixed $right): OperatorExpression
    {
        return self::operator('!=', $left, $right);
    }

    public static function greater(mixed $left, mixed $right): OperatorExpression
    {
        return self::operator('>', $left, $right);
    }

    public static function greaterOrEquals(mixed $left, mixed $right): OperatorExpression
    {
        return self::operator('>=', $left, $right);
    }

    public static function less(mixed $left, mixed $right): OperatorExpression
    {
        return self::operator('<', $left, $right);
    }

    public static function lessOrEquals(mixed $left, mixed $right): OperatorExpression
    {
        return self::operator('<=', $left, $right);
    }

    /**
     * left IN right. The right side is an expression (a tuple, an array, a parameter, a table),
     * a statement (a subquery) or a PHP array (a tuple of literals).
     */
    public static function in(mixed $left, mixed $right, bool $not = false, bool $global = false): InExpression
    {
        $right = match (true) {
            $right instanceof SelectCommon => new SubselectExpression($right),
            \is_array($right) => new TupleExpression($right),
            default => Constant::fromValue($right),
        };

        return new InExpression(Constant::fromValue($left), $right, $not, $global);
    }

    public static function between(mixed $argument, mixed $left, mixed $right, bool $not = false): BetweenExpression
    {
        return new BetweenExpression(
            Constant::fromValue($argument),
            Constant::fromValue($left),
            Constant::fromValue($right),
            $not
        );
    }

    public static function like(
        mixed $argument,
        mixed $pattern,
        PatternOperator $operator = PatternOperator::Like,
    ): PatternMatchingExpression {
        return new PatternMatchingExpression(Constant::fromValue($argument), Constant::fromValue($pattern), $operator);
    }

    public static function isNull(ScalarExpression $argument): IsNullExpression
    {
        return new IsNullExpression($argument);
    }

    public static function isNotNull(ScalarExpression $argument): IsNullExpression
    {
        return new IsNullExpression($argument, true);
    }

    public static function tuple(mixed ...$elements): TupleExpression
    {
        return new TupleExpression(\array_values($elements));
    }

    public static function array(mixed ...$elements): ArrayExpression
    {
        return new ArrayExpression(\array_values($elements));
    }

    /**
     * An element of a tuple: argument.1, argument.name
     */
    public static function tupleElement(ScalarExpression $argument, int|string $element): TupleElementExpression
    {
        return new TupleElementExpression($argument, $element);
    }

    /**
     * An element of an array or of a map: argument[index]
     */
    public static function subscript(ScalarExpression $argument, mixed $index): SubscriptExpression
    {
        return new SubscriptExpression($argument, Constant::fromValue($index));
    }

    /**
     * CAST(argument AS Type), or argument::Type with $operator
     */
    public static function cast(mixed $argument, string $type, bool $operator = false): CastExpression
    {
        return new CastExpression(Constant::fromValue($argument), $type, $operator);
    }

    public static function interval(mixed $value, IntervalUnit $unit): IntervalExpression
    {
        return new IntervalExpression(Constant::fromValue($value), $unit);
    }

    /**
     * lambda('x', body), lambda(['x', 'y'], body)
     *
     * @param string|list<string> $parameters
     */
    public static function lambda(string|array $parameters, ScalarExpression $body): LambdaExpression
    {
        return new LambdaExpression((array) $parameters, $body);
    }

    public static function subquery(SelectCommon $statement): SubselectExpression
    {
        return new SubselectExpression($statement);
    }

    public static function exists(SelectCommon $statement): ExistsExpression
    {
        return new ExistsExpression($statement);
    }

    /**
     * CASE [argument] WHEN ... THEN ... [ELSE ...] END
     *
     * @param list<array{mixed, mixed}> $whenClauses pairs [condition or value, result]
     */
    public static function case(array $whenClauses, mixed $else = null, mixed $argument = null): CaseExpression
    {
        return new CaseExpression(
            \array_map(
                static fn (array $pair): WhenExpression => new WhenExpression(
                    Constant::fromValue($pair[0]),
                    Constant::fromValue($pair[1])
                ),
                $whenClauses
            ),
            null === $else ? null : Constant::fromValue($else),
            null === $argument ? null : Constant::fromValue($argument)
        );
    }

    /**
     * A table in FROM: table('t'), table(['db', 't'], 'alias', final: true)
     *
     * @param string|list<string> $name
     */
    public static function table(string|array $name, ?string $alias = null, bool $final = false): TableReference
    {
        return new TableReference($name, $alias, $final);
    }

    /**
     * A subquery in FROM
     */
    public static function subselect(SelectCommon $statement, ?string $alias = null): Subselect
    {
        return new Subselect($statement, $alias);
    }

    /**
     * A table function in FROM: tableFunction('numbers', [10], 'n')
     *
     * @param list<mixed> $arguments
     */
    public static function tableFunction(string $name, array $arguments = [], ?string $alias = null): TableFunction
    {
        return new TableFunction(new FunctionCall($name, $arguments), $alias);
    }

    /**
     * A named subquery for the WITH clause: alias AS (SELECT ...)
     */
    public static function cte(string $alias, SelectCommon $statement, bool $materialized = false): CommonTableExpression
    {
        return new CommonTableExpression($statement, $alias, $materialized);
    }
}
