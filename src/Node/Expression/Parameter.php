<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\Expression;

use Trackpoint\ClickHouseBuilder\Enum\Precedence;
use Trackpoint\ClickHouseBuilder\Exception\InvalidArgumentException;
use Trackpoint\ClickHouseBuilder\Node\GenericNode;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * A query parameter: {name:Type}. The type is written into the query as it is given.
 */
class Parameter extends GenericNode implements ScalarExpression
{
    public function __construct(public readonly string $name, public readonly string $type)
    {
        if (!\preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name)) {
            throw new InvalidArgumentException(\sprintf("'%s' is not a name of a query parameter", $name));
        }
        if ('' === \trim($type) || \str_contains($type, '}')) {
            throw new InvalidArgumentException(\sprintf("'%s' is not a type of a query parameter", $type));
        }
    }

    public function getPrecedence(): Precedence
    {
        return Precedence::Atom;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkParameter($this);
    }
}
