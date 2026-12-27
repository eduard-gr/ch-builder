<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

/**
 * The WINDOW clause
 *
 * @extends NodeList<WindowDefinition>
 */
class WindowList extends NodeList
{
    protected static function allowedElementClasses(): array
    {
        return [WindowDefinition::class];
    }
}
