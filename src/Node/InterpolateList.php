<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Node;

/**
 * INTERPOLATE of ORDER BY ... WITH FILL; an empty list is INTERPOLATE without columns (all of them).
 * A string given to the list is a column without an expression.
 *
 * @extends NodeList<InterpolateElement>
 */
class InterpolateList extends NodeList
{
    protected static function allowedElementClasses(): array
    {
        return [InterpolateElement::class];
    }

    protected function prepareElement(mixed $value): Node
    {
        return parent::prepareElement(\is_string($value) ? new InterpolateElement($value) : $value);
    }
}
