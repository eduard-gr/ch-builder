<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Enum\OrderByDirection;
use Trackpoint\ClickHouseBuilder\Node;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * ORDER BY. An expression given to the list becomes an element without a direction.
 *
 * @extends NodeList<OrderByElement>
 */
class OrderByClause extends NodeList
{
    /** ORDER BY ALL: by every column of the SELECT list; the elements of the list are not written then */
    public bool $all = false;

    public ?OrderByDirection $allDirection = null;

    public ?InterpolateList $interpolate = null {
        /** @param iterable<mixed> $value */
        set(?iterable $value) => null === $value
            ? $this->adoptProperty('interpolate', null)
            : $this->adoptListProperty('interpolate', InterpolateList::class, $value);
    }

    protected static function allowedElementClasses(): array
    {
        return [OrderByElement::class];
    }

    protected function prepareElement(mixed $value): Node
    {
        return parent::prepareElement($value instanceof ScalarExpression ? new OrderByElement($value) : $value);
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkOrderByClause($this);
    }
}
