<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node\Expression;

use Trackpoint\ClickHouseBuilder\Enum\Precedence;
use Trackpoint\ClickHouseBuilder\Exception\InvalidArgumentException;
use Trackpoint\ClickHouseBuilder\Node\NodeList;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * CASE [argument] WHEN ... THEN ... [ELSE ...] END; the list holds the WHEN clauses
 *
 * @extends NodeList<WhenExpression>
 */
class CaseExpression extends NodeList implements ScalarExpression
{
    public ?ScalarExpression $argument = null {
        set => $this->adoptProperty('argument', $value);
    }

    public ?ScalarExpression $else = null {
        set => $this->adoptProperty('else', $value);
    }

    /**
     * @param iterable<WhenExpression> $whenClauses
     */
    public function __construct(iterable $whenClauses, ?ScalarExpression $else = null, ?ScalarExpression $argument = null)
    {
        parent::__construct($whenClauses);
        if (0 === \count($this)) {
            throw new InvalidArgumentException('CASE needs at least one WHEN clause');
        }
        $this->else = $else;
        $this->argument = $argument;
    }

    protected static function allowedElementClasses(): array
    {
        return [WhenExpression::class];
    }

    public function getPrecedence(): Precedence
    {
        return Precedence::Atom;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkCaseExpression($this);
    }
}
