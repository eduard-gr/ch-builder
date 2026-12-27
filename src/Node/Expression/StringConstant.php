<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\Expression;

use Trackpoint\ClickHouseBuilder\TreeWalker;

class StringConstant extends Constant
{
    public function __construct(public readonly string $value)
    {
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkStringConstant($this);
    }
}
