<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\From;

use Trackpoint\ClickHouseBuilder\Node\NodeList;

/**
 * FROM; several elements are written with commas (a cross join)
 *
 * @extends NodeList<FromElement>
 */
class FromList extends NodeList
{
    protected static function allowedElementClasses(): array
    {
        return [FromElement::class];
    }
}
