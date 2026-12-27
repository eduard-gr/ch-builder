<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\Expression;

use Trackpoint\ClickHouseBuilder\Enum\LogicalOperator;
use Trackpoint\ClickHouseBuilder\Enum\Precedence;
use Trackpoint\ClickHouseBuilder\Node\NodeList;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * Expressions joined by AND or by OR
 *
 * @extends NodeList<ScalarExpression>
 */
class LogicalExpression extends NodeList implements ScalarExpression
{
    /**
     * @param iterable<ScalarExpression> $terms
     */
    public function __construct(public readonly LogicalOperator $operator, iterable $terms = [])
    {
        parent::__construct($terms);
    }

    protected static function allowedElementClasses(): array
    {
        return [ScalarExpression::class];
    }

    public function getPrecedence(): Precedence
    {
        return LogicalOperator::And === $this->operator ? Precedence::And : Precedence::Or;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkLogicalExpression($this);
    }
}
