<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Enum\WindowFrameMode;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * The frame of a window: mode start, or mode BETWEEN start AND end
 */
class WindowFrameClause extends GenericNode
{
    public WindowFrameBound $start {
        set => $this->adoptProperty('start', $value);
    }

    public ?WindowFrameBound $end = null {
        set => $this->adoptProperty('end', $value);
    }

    public function __construct(
        public WindowFrameMode $mode,
        WindowFrameBound $start,
        ?WindowFrameBound $end = null,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkWindowFrameClause($this);
    }
}
