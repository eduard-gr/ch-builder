<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\Expression;

use Trackpoint\ClickHouseBuilder\Enum\Precedence;
use Trackpoint\ClickHouseBuilder\Exception\InvalidArgumentException;
use Trackpoint\ClickHouseBuilder\Node\GenericNode;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * An arithmetic, comparison or concatenation operator; without the left operand a unary minus or plus
 */
class OperatorExpression extends GenericNode implements ScalarExpression
{
    private const PRECEDENCES = [
        '='   => Precedence::Comparison,
        '=='  => Precedence::Comparison,
        '!='  => Precedence::Comparison,
        '<>'  => Precedence::Comparison,
        '<=>' => Precedence::Comparison,
        '<'   => Precedence::Comparison,
        '<='  => Precedence::Comparison,
        '>'   => Precedence::Comparison,
        '>='  => Precedence::Comparison,
        '||'  => Precedence::Concatenation,
        '+'   => Precedence::Addition,
        '-'   => Precedence::Addition,
        '*'   => Precedence::Multiplication,
        '/'   => Precedence::Multiplication,
        '%'   => Precedence::Multiplication,
        'DIV' => Precedence::Multiplication,
        'MOD' => Precedence::Multiplication,
    ];

    public readonly string $operator;

    public ?ScalarExpression $left = null {
        set => $this->adoptProperty('left', $value);
    }

    public ScalarExpression $right {
        set => $this->adoptProperty('right', $value);
    }

    public function __construct(string $operator, ?ScalarExpression $left, ScalarExpression $right)
    {
        $operator = \strtoupper($operator);
        if (!isset(self::PRECEDENCES[$operator])) {
            throw new InvalidArgumentException(\sprintf("Unknown operator '%s'", $operator));
        }
        if (null === $left && '-' !== $operator && '+' !== $operator) {
            throw new InvalidArgumentException(\sprintf("Operator '%s' needs the left operand", $operator));
        }
        $this->operator = $operator;
        $this->left = $left;
        $this->right = $right;
    }

    public function getPrecedence(): Precedence
    {
        return null === $this->left ? Precedence::UnaryMinus : self::PRECEDENCES[$this->operator];
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkOperatorExpression($this);
    }
}
