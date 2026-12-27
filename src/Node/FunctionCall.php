<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Enum\Precedence;
use Trackpoint\ClickHouseBuilder\Exception\InvalidArgumentException;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * A call of a function: name[(parameters)]([DISTINCT] arguments) [FILTER (WHERE ...)] [OVER ...]
 */
class FunctionCall extends GenericNode implements ScalarExpression
{
    public ExpressionList $arguments {
        /** @param iterable<mixed> $value */
        set(iterable $value) => $this->adoptListProperty('arguments', ExpressionList::class, $value);
    }

    /** The parameters of a parametric aggregate function: quantile(0.9)(x) */
    public ?ExpressionList $parameters = null {
        /** @param iterable<mixed> $value */
        set(?iterable $value) => null === $value
            ? $this->adoptProperty('parameters', null)
            : $this->adoptListProperty('parameters', ExpressionList::class, $value);
    }

    public ?ScalarExpression $filter = null {
        set => $this->adoptProperty('filter', $value);
    }

    public ?WindowDefinition $over = null {
        set => $this->adoptProperty('over', $value);
    }

    /**
     * @param iterable<mixed> $arguments expressions; PHP values become literals
     * @param iterable<mixed>|null $parameters
     */
    public function __construct(
        public string $name,
        iterable $arguments = [],
        ?iterable $parameters = null,
        public bool $distinct = false,
        ?ScalarExpression $filter = null,
        ?WindowDefinition $over = null,
    ) {
        if ('' === $name) {
            throw new InvalidArgumentException('A function call needs the name of the function');
        }
        $this->arguments = $arguments;
        $this->parameters = $parameters;
        $this->filter = $filter;
        $this->over = $over;
    }

    public function getPrecedence(): Precedence
    {
        return Precedence::Atom;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkFunctionCall($this);
    }
}
