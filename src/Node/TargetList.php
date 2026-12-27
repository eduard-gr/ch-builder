<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Node;

/**
 * The SELECT list. An expression given to it becomes an element without an alias
 *
 * @extends NodeList<TargetElement>
 */
class TargetList extends NodeList
{
    protected static function allowedElementClasses(): array
    {
        return [TargetElement::class];
    }

    protected function prepareElement(mixed $value): Node
    {
        return parent::prepareElement($value instanceof ScalarExpression ? new TargetElement($value) : $value);
    }
}
