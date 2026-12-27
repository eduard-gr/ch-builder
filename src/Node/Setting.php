<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * One setting of the SETTINGS clause: name = value
 */
class Setting extends GenericNode
{
    public ScalarExpression $value {
        set => $this->adoptProperty('value', $value);
    }

    public function __construct(public string $name, ScalarExpression $value)
    {
        $this->value = $value;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkSetting($this);
    }
}
