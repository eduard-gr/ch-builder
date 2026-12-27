<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\From;

use Trackpoint\ClickHouseBuilder\Node\GenericNode;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * SAMPLE ratio [OFFSET offset]; the ratio is a number of rows or a part such as 1 / 10
 */
class SampleClause extends GenericNode
{
    public ScalarExpression $ratio {
        set => $this->adoptProperty('ratio', $value);
    }

    public ?ScalarExpression $offset = null {
        set => $this->adoptProperty('offset', $value);
    }

    public function __construct(ScalarExpression $ratio, ?ScalarExpression $offset = null)
    {
        $this->ratio = $ratio;
        $this->offset = $offset;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkSampleClause($this);
    }
}
