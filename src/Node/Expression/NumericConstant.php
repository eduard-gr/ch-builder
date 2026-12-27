<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\Expression;

use Trackpoint\ClickHouseBuilder\Exception\InvalidArgumentException;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * A number. A string is taken as the text of the literal (for values PHP cannot hold: UInt64, Decimal)
 */
class NumericConstant extends Constant
{
    public readonly string $value;

    public function __construct(int|float|string $value)
    {
        if (\is_int($value)) {
            $value = (string) $value;
        } elseif (\is_float($value)) {
            $value = match (true) {
                \is_nan($value) => 'nan',
                \is_infinite($value) => $value > 0 ? 'inf' : '-inf',
                default => \var_export($value, true),
            };
        } elseif (
            !\preg_match(
                '/^[+-]?(\d+\.?\d*(e[+-]?\d+)?|\.\d+(e[+-]?\d+)?|0x[0-9a-f]+|0b[01]+|inf|nan)$/i',
                $value
            )
        ) {
            throw new InvalidArgumentException(\sprintf("'%s' is not a numeric literal", $value));
        }
        $this->value = $value;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkNumericConstant($this);
    }
}
