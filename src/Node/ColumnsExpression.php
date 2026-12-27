<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Enum\Precedence;

/**
 * What stands for several columns at once and may carry the modifiers APPLY, EXCEPT and REPLACE
 */
abstract class ColumnsExpression extends GenericNode implements ScalarExpression
{
    public ModifierList $modifiers {
        /** @param iterable<mixed> $value */
        set(iterable $value) => $this->adoptListProperty('modifiers', ModifierList::class, $value);
    }

    public function getPrecedence(): Precedence
    {
        return Precedence::Atom;
    }
}
