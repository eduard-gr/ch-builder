<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder;

use Trackpoint\ClickHouseBuilder\Enum\SetOperator;

/**
 * Two statements combined by UNION, INTERSECT or EXCEPT
 */
class SetOpSelect extends SelectCommon
{
    public SelectCommon $left {
        set => $this->adoptProperty('left', $value);
    }

    public SelectCommon $right {
        set => $this->adoptProperty('right', $value);
    }

    public function __construct(
        SelectCommon $left,
        SelectCommon $right,
        public SetOperator $operator = SetOperator::UnionAll,
    ) {
        parent::__construct();
        $this->left = $left;
        $this->right = $right;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkSetOpSelectStatement($this);
    }
}
