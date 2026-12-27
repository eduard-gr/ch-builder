<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\Expression;

use Trackpoint\ClickHouseBuilder\Enum\KeywordConstantName;
use Trackpoint\ClickHouseBuilder\Enum\Precedence;
use Trackpoint\ClickHouseBuilder\Exception\InvalidArgumentException;
use Trackpoint\ClickHouseBuilder\Node\GenericNode;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;

/**
 * A literal
 */
abstract class Constant extends GenericNode implements ScalarExpression
{
    public function getPrecedence(): Precedence
    {
        return Precedence::Atom;
    }

    /**
     * Turns a PHP value into a literal: null, bool, int, float, string, or an array of them (an array literal).
     * An expression is returned as it is.
     */
    public static function fromValue(mixed $value): ScalarExpression
    {
        return match (true) {
            $value instanceof ScalarExpression => $value,
            null === $value => new KeywordConstant(KeywordConstantName::Null),
            \is_bool($value) => new KeywordConstant($value ? KeywordConstantName::True : KeywordConstantName::False),
            \is_int($value), \is_float($value) => new NumericConstant($value),
            \is_string($value) => new StringConstant($value),
            \is_array($value) => new ArrayExpression($value),
            default => throw new InvalidArgumentException(
                \sprintf('A value of type %s can not be written as a literal', \get_debug_type($value))
            ),
        };
    }
}
