<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\Expression;

use Trackpoint\ClickHouseBuilder\Enum\KeywordConstantName;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * NULL, true or false
 */
class KeywordConstant extends Constant
{
    public function __construct(public readonly KeywordConstantName $name)
    {
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkKeywordConstant($this);
    }
}
