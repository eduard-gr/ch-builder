<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\Expression;

use Trackpoint\ClickHouseBuilder\Enum\PatternOperator;
use Trackpoint\ClickHouseBuilder\Enum\Precedence;
use Trackpoint\ClickHouseBuilder\Node\GenericNode;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * argument LIKE pattern and its relatives
 */
class PatternMatchingExpression extends GenericNode implements ScalarExpression
{
    public ScalarExpression $argument {
        set => $this->adoptProperty('argument', $value);
    }

    public ScalarExpression $pattern {
        set => $this->adoptProperty('pattern', $value);
    }

    public function __construct(
        ScalarExpression $argument,
        ScalarExpression $pattern,
        public PatternOperator $operator = PatternOperator::Like,
    ) {
        $this->argument = $argument;
        $this->pattern = $pattern;
    }

    public function getPrecedence(): Precedence
    {
        return Precedence::Comparison;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkPatternMatchingExpression($this);
    }
}
