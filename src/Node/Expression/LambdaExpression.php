<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\Expression;

use Trackpoint\ClickHouseBuilder\Enum\Precedence;
use Trackpoint\ClickHouseBuilder\Exception\InvalidArgumentException;
use Trackpoint\ClickHouseBuilder\Node\GenericNode;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * A lambda: x -> x * 2, (x, y) -> x + y
 */
class LambdaExpression extends GenericNode implements ScalarExpression
{
    /** @var list<string> */
    public readonly array $parameters;

    public ScalarExpression $body {
        set => $this->adoptProperty('body', $value);
    }

    /**
     * @param list<string> $parameters names of the arguments
     */
    public function __construct(array $parameters, ScalarExpression $body)
    {
        if ([] === $parameters) {
            throw new InvalidArgumentException('A lambda needs at least one argument');
        }
        $this->parameters = $parameters;
        $this->body = $body;
    }

    public function getPrecedence(): Precedence
    {
        return Precedence::Lambda;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkLambdaExpression($this);
    }
}
