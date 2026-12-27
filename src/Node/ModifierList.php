<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

/**
 * @extends NodeList<ColumnModifier>
 */
class ModifierList extends NodeList
{
    protected static function allowedElementClasses(): array
    {
        return [ColumnModifier::class];
    }
}
