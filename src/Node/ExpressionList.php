<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Node;
use Trackpoint\ClickHouseBuilder\Node\Expression\Constant;

/**
 * A list of expressions. A PHP value given to it (number, string, bool, null, array) becomes a literal
 *
 * @extends NodeList<ScalarExpression>
 */
class ExpressionList extends NodeList
{
    protected static function allowedElementClasses(): array
    {
        return [ScalarExpression::class];
    }

    protected function prepareElement(mixed $value): Node
    {
        return parent::prepareElement($value instanceof Node ? $value : Constant::fromValue($value));
    }
}
