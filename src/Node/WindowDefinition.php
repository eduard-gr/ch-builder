<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * A window: an element of the WINDOW clause (with a name) or what follows OVER.
 * A definition that has only $refName is a reference to a named window: OVER w.
 */
class WindowDefinition extends GenericNode
{
    public ExpressionList $partition {
        /** @param iterable<mixed> $value */
        set(iterable $value) => $this->adoptListProperty('partition', ExpressionList::class, $value);
    }

    public OrderByClause $order {
        /** @param iterable<mixed> $value */
        set(iterable $value) => $this->adoptListProperty('order', OrderByClause::class, $value);
    }

    public ?WindowFrameClause $frame = null {
        set => $this->adoptProperty('frame', $value);
    }

    /**
     * @param string|null $name the name the WINDOW clause gives to the window
     * @param string|null $refName the named window this one is based on
     * @param iterable<mixed> $partition
     * @param iterable<mixed> $order
     */
    public function __construct(
        public ?string $name = null,
        public ?string $refName = null,
        iterable $partition = [],
        iterable $order = [],
        ?WindowFrameClause $frame = null,
    ) {
        $this->partition = $partition;
        $this->order = $order;
        $this->frame = $frame;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkWindowDefinition($this);
    }
}
