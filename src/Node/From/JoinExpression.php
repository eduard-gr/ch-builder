<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\From;

use Trackpoint\ClickHouseBuilder\Enum\JoinStrictness;
use Trackpoint\ClickHouseBuilder\Enum\JoinType;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * left [GLOBAL] [ALL|ANY|ASOF] type [SEMI|ANTI] JOIN right [ON condition | USING (columns)]
 */
class JoinExpression extends FromElement
{
    public FromElement $left {
        set => $this->adoptProperty('left', $value);
    }

    public FromElement $right {
        set => $this->adoptProperty('right', $value);
    }

    public ?ScalarExpression $on = null {
        set => $this->adoptProperty('on', $value);
    }

    /**
     * @param list<string> $using the columns of USING
     */
    public function __construct(
        FromElement $left,
        FromElement $right,
        public JoinType $type = JoinType::Inner,
        public ?JoinStrictness $strictness = null,
        public bool $global = false,
        ?ScalarExpression $on = null,
        public array $using = [],
    ) {
        $this->left = $left;
        $this->right = $right;
        $this->on = $on;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkJoinExpression($this);
    }
}
