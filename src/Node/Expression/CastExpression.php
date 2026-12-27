<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\Expression;

use Trackpoint\ClickHouseBuilder\Enum\Precedence;
use Trackpoint\ClickHouseBuilder\Exception\InvalidArgumentException;
use Trackpoint\ClickHouseBuilder\Node\GenericNode;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * A conversion to a type: CAST(argument AS Type), or argument::Type when $operator is set.
 * The type is written into the query as it is given.
 */
class CastExpression extends GenericNode implements ScalarExpression
{
    public ScalarExpression $argument {
        set => $this->adoptProperty('argument', $value);
    }

    public function __construct(ScalarExpression $argument, public string $type, public bool $operator = false)
    {
        if ('' === \trim($type)) {
            throw new InvalidArgumentException('CAST needs a type');
        }
        $this->argument = $argument;
    }

    public function getPrecedence(): Precedence
    {
        return $this->operator ? Precedence::Access : Precedence::Atom;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkCastExpression($this);
    }
}
