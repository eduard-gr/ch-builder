<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder;

use Trackpoint\ClickHouseBuilder\Enum\JoinStrictness;
use Trackpoint\ClickHouseBuilder\Enum\JoinType;
use Trackpoint\ClickHouseBuilder\Enum\Precedence;
use Trackpoint\ClickHouseBuilder\Enum\WindowFrameDirection;
use Trackpoint\ClickHouseBuilder\Exception\InvalidArgumentException;
use Trackpoint\ClickHouseBuilder\Node\ApplyModifier;
use Trackpoint\ClickHouseBuilder\Node\ColumnReference;
use Trackpoint\ClickHouseBuilder\Node\ColumnsExpression;
use Trackpoint\ClickHouseBuilder\Node\ColumnsMatcher;
use Trackpoint\ClickHouseBuilder\Node\CommonTableExpression;
use Trackpoint\ClickHouseBuilder\Node\CubeOrRollupClause;
use Trackpoint\ClickHouseBuilder\Node\ExceptModifier;
use Trackpoint\ClickHouseBuilder\Node\Expression\AliasedExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\ArrayExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\BetweenExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\CaseExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\CastExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\ExistsExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\InExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\IntervalExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\IsNullExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\KeywordConstant;
use Trackpoint\ClickHouseBuilder\Node\Expression\LambdaExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\LogicalExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\NotExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\NumericConstant;
use Trackpoint\ClickHouseBuilder\Node\Expression\OperatorExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\Parameter;
use Trackpoint\ClickHouseBuilder\Node\Expression\PatternMatchingExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\StringConstant;
use Trackpoint\ClickHouseBuilder\Node\Expression\SubscriptExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\SubselectExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\TupleElementExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\TupleExpression;
use Trackpoint\ClickHouseBuilder\Node\Expression\WhenExpression;
use Trackpoint\ClickHouseBuilder\Node\From\ArrayJoinExpression;
use Trackpoint\ClickHouseBuilder\Node\From\JoinExpression;
use Trackpoint\ClickHouseBuilder\Node\From\SampleClause;
use Trackpoint\ClickHouseBuilder\Node\From\Subselect;
use Trackpoint\ClickHouseBuilder\Node\From\TableFunction;
use Trackpoint\ClickHouseBuilder\Node\From\TableReference;
use Trackpoint\ClickHouseBuilder\Node\FunctionCall;
use Trackpoint\ClickHouseBuilder\Node\GroupByClause;
use Trackpoint\ClickHouseBuilder\Node\GroupByElement;
use Trackpoint\ClickHouseBuilder\Node\GroupingSetsClause;
use Trackpoint\ClickHouseBuilder\Node\InterpolateElement;
use Trackpoint\ClickHouseBuilder\Node\IntoOutfileClause;
use Trackpoint\ClickHouseBuilder\Node\LimitByClause;
use Trackpoint\ClickHouseBuilder\Node\NodeList;
use Trackpoint\ClickHouseBuilder\Node\OrderByClause;
use Trackpoint\ClickHouseBuilder\Node\OrderByElement;
use Trackpoint\ClickHouseBuilder\Node\ReplaceModifier;
use Trackpoint\ClickHouseBuilder\Node\ScalarExpression;
use Trackpoint\ClickHouseBuilder\Node\Setting;
use Trackpoint\ClickHouseBuilder\Node\Star;
use Trackpoint\ClickHouseBuilder\Node\TargetElement;
use Trackpoint\ClickHouseBuilder\Node\WhereOrHavingClause;
use Trackpoint\ClickHouseBuilder\Node\WindowDefinition;
use Trackpoint\ClickHouseBuilder\Node\WindowFrameBound;
use Trackpoint\ClickHouseBuilder\Node\WindowFrameClause;
use Trackpoint\ClickHouseBuilder\Node\WithClause;
use Trackpoint\ClickHouseBuilder\Node\WithFillClause;

/**
 * Writes the tree as SQL
 */
class SqlBuilderWalker implements TreeWalker
{
    /** Words that are written in backticks when used as a name */
    private const KEYWORDS = [
        'ALL' => true, 'AND' => true, 'ANTI' => true, 'ANY' => true, 'ARRAY' => true, 'AS' => true, 'ASC' => true,
        'ASOF' => true, 'BETWEEN' => true, 'BY' => true, 'CASE' => true, 'CAST' => true, 'CROSS' => true,
        'CUBE' => true, 'DESC' => true, 'DISTINCT' => true, 'DIV' => true, 'ELSE' => true, 'END' => true,
        'EXCEPT' => true, 'EXISTS' => true, 'FALSE' => true, 'FETCH' => true, 'FILL' => true, 'FINAL' => true,
        'FORMAT' => true, 'FROM' => true, 'FULL' => true, 'GLOBAL' => true, 'GROUP' => true, 'HAVING' => true,
        'ILIKE' => true, 'IN' => true, 'INNER' => true, 'INTERSECT' => true, 'INTERVAL' => true, 'INTO' => true,
        'IS' => true, 'JOIN' => true, 'LEFT' => true, 'LIKE' => true, 'LIMIT' => true, 'MOD' => true,
        'NOT' => true, 'NULL' => true, 'NULLS' => true, 'OFFSET' => true, 'ON' => true, 'OR' => true,
        'ORDER' => true, 'OUTER' => true, 'PASTE' => true, 'PREWHERE' => true, 'QUALIFY' => true,
        'REGEXP' => true, 'RIGHT' => true, 'ROLLUP' => true, 'SAMPLE' => true, 'SELECT' => true, 'SEMI' => true,
        'SETTINGS' => true, 'THEN' => true, 'TIES' => true, 'TOTALS' => true, 'TRUE' => true, 'UNION' => true,
        'USING' => true, 'WHEN' => true, 'WHERE' => true, 'WINDOW' => true, 'WITH' => true,
    ];

    protected string $indent;

    protected string $linebreak;

    protected int $wrap;

    protected int $indentLevel = 0;

    /**
     * @param array{indent?: string, linebreak?: string, wrap?: int} $options
     *      indent: the text of one level of indentation, four spaces by default;
     *      linebreak: what separates the clauses, "\n" by default; an empty string writes the query in one line;
     *      wrap: a list or a condition longer than this is written one element per line, 100 by default
     */
    public function __construct(array $options = [])
    {
        $this->linebreak = $options['linebreak'] ?? "\n";
        $this->indent = '' === $this->linebreak ? '' : $options['indent'] ?? '    ';
        $this->wrap = $options['wrap'] ?? 100;
    }

    /**
     * A walker that writes the query in one line
     */
    public static function compact(): self
    {
        return new self(['linebreak' => '']);
    }

    protected function getIndent(): string
    {
        return \str_repeat($this->indent, $this->indentLevel);
    }

    protected function multiline(): bool
    {
        return '' !== $this->linebreak;
    }

    /**
     * @param iterable<Node> $nodes
     * @return list<string>
     */
    protected function walkNodes(iterable $nodes): array
    {
        $parts = [];
        foreach ($nodes as $node) {
            $parts[] = $node->dispatch($this);
        }

        return $parts;
    }

    /**
     * @param iterable<Node> $nodes
     */
    protected function inline(iterable $nodes): string
    {
        return \implode(', ', $this->walkNodes($nodes));
    }

    /**
     * Joins the elements of a clause: in one line while it fits, otherwise one element per line
     *
     * @param list<string> $parts
     */
    protected function implode(string $lead, array $parts, string $tail = ''): string
    {
        $line = $lead . \implode(', ', $parts) . $tail;
        if (!$this->multiline() || (\mb_strlen($line) <= $this->wrap && !\str_contains($line, $this->linebreak))) {
            return $line;
        }
        $indent = $this->getIndent();

        return \rtrim($lead) . $this->linebreak . $indent . \implode(',' . $this->linebreak . $indent, $parts) . $tail;
    }

    protected function identifier(string $name, bool $checkKeywords = true): string
    {
        if (
            \preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name)
            && !($checkKeywords && isset(self::KEYWORDS[\strtoupper($name)]))
        ) {
            return $name;
        }

        return '`' . \strtr($name, ['\\' => '\\\\', '`' => '\\`']) . '`';
    }

    /**
     * @param list<string> $parts
     */
    protected function qualifiedName(array $parts): string
    {
        return \implode('.', \array_map(fn (string $part): string => $this->identifier($part), $parts));
    }

    protected function string(string $value): string
    {
        return "'" . \strtr($value, [
            '\\' => '\\\\',
            "'"  => "\\'",
            "\n" => '\\n',
            "\r" => '\\r',
            "\t" => '\\t',
            "\0" => '\\0',
        ]) . "'";
    }

    /**
     * Writes an operand, in parentheses when it binds weaker than the expression it stands in
     *
     * @param bool $strict parentheses are needed for an operand of the same precedence too
     */
    protected function operand(ScalarExpression $expression, Precedence $min, bool $strict = false): string
    {
        $sql = $expression->dispatch($this);
        $precedence = $expression->getPrecedence()->value;

        return $precedence < $min->value || ($strict && $precedence === $min->value) ? '(' . $sql . ')' : $sql;
    }

    protected function parenthesized(SelectCommon $statement): string
    {
        if (!$this->multiline()) {
            return '(' . $statement->dispatch($this) . ')';
        }
        $this->indentLevel++;
        $sql = $statement->dispatch($this);
        $this->indentLevel--;

        return '(' . $this->linebreak . $sql . $this->linebreak . $this->getIndent() . ')';
    }

    /**
     * SETTINGS, INTO OUTFILE and FORMAT, which close a statement of either kind
     *
     * @return list<string>
     */
    protected function closingClauses(SelectCommon $statement, string $indent): array
    {
        $clauses = [];
        if (0 < \count($statement->settings)) {
            $clauses[] = $this->implode($indent . 'SETTINGS ', $this->walkNodes($statement->settings));
        }
        if (null !== $statement->intoOutfile) {
            $clauses[] = $indent . $statement->intoOutfile->dispatch($this);
        }
        if (null !== $statement->format) {
            if (!\preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $statement->format)) {
                throw new InvalidArgumentException(\sprintf("'%s' is not a name of a format", $statement->format));
            }
            $clauses[] = $indent . 'FORMAT ' . $statement->format;
        }

        return $clauses;
    }

    public function walkSelectStatement(Select $node): string
    {
        if (0 === \count($node->list)) {
            throw new InvalidArgumentException('The SELECT list is empty');
        }
        $clauses = [];
        $indent = $this->getIndent();
        $this->indentLevel++;

        if (0 < \count($node->with)) {
            $clauses[] = $this->implode(
                $indent . 'WITH ' . ($node->with->recursive ? 'RECURSIVE ' : ''),
                $this->walkNodes($node->with)
            );
        }

        $lead = $indent . 'SELECT ';
        if (true === $node->distinct) {
            $lead .= 'DISTINCT ';
        } elseif (false !== $node->distinct) {
            $lead .= 'DISTINCT ON (' . $this->inline($node->distinct) . ') ';
        }
        $clauses[] = $this->implode($lead, $this->walkNodes($node->list));

        if (0 < \count($node->from)) {
            // joins are written one per line, so the elements are never packed into one
            $clauses[] = $indent . 'FROM ' . \implode(
                $this->multiline() && 1 < \count($node->from) ? ',' . $this->linebreak . $this->getIndent() : ', ',
                $this->walkNodes($node->from)
            );
        }
        if (null !== $node->prewhere->condition) {
            $clauses[] = $indent . 'PREWHERE ' . $node->prewhere->dispatch($this);
        }
        if (null !== $node->where->condition) {
            $clauses[] = $indent . 'WHERE ' . $node->where->dispatch($this);
        }
        if ($node->group->all || 0 < \count($node->group)) {
            $clauses[] = $this->implode(
                $indent . 'GROUP BY ',
                $node->group->all ? ['ALL'] : $this->walkNodes($node->group),
                $this->groupByTail($node->group)
            );
        }
        if (null !== $node->having->condition) {
            $clauses[] = $indent . 'HAVING ' . $node->having->dispatch($this);
        }
        if (0 < \count($node->window)) {
            $clauses[] = $this->implode($indent . 'WINDOW ', $this->walkNodes($node->window));
        }
        if (null !== $node->qualify->condition) {
            $clauses[] = $indent . 'QUALIFY ' . $node->qualify->dispatch($this);
        }
        if ($node->order->all || 0 < \count($node->order)) {
            $clauses[] = $this->implode(
                $indent . 'ORDER BY ',
                $this->orderByParts($node->order),
                $this->orderByTail($node->order)
            );
        }
        if (null !== $node->limitBy) {
            $clauses[] = $indent . $node->limitBy->dispatch($this);
        }
        if ('' !== ($limit = $this->limit($node))) {
            $clauses[] = $indent . $limit;
        }
        \array_push($clauses, ...$this->closingClauses($node, $indent));

        $this->indentLevel--;

        return \implode($this->multiline() ? $this->linebreak : ' ', $clauses);
    }

    protected function limit(Select $node): string
    {
        $limit = $node->limit?->dispatch($this);
        $offset = $node->offset?->dispatch($this);
        $parts = [];
        if ($node->fetchSyntax) {
            // FETCH is not accepted without OFFSET before it
            if (null !== $offset || null !== $limit) {
                $parts[] = 'OFFSET ' . ($offset ?? '0') . ' ROWS';
            }
            if (null !== $limit) {
                $parts[] = 'FETCH FIRST ' . $limit . ' ROWS ' . ($node->limitWithTies ? 'WITH TIES' : 'ONLY');
            }
        } elseif (null === $limit) {
            if (null !== $offset) {
                $parts[] = 'OFFSET ' . $offset;
            }
        } elseif ($node->limitWithTies) {
            $parts[] = 'LIMIT ' . (null === $offset ? '' : $offset . ', ') . $limit . ' WITH TIES';
        } else {
            $parts[] = 'LIMIT ' . $limit . (null === $offset ? '' : ' OFFSET ' . $offset);
        }

        return \implode(' ', $parts);
    }

    public function walkSetOpSelectStatement(SetOpSelect $node): string
    {
        $indent = $this->getIndent();
        $clauses = [
            $this->setOperand($node, $node->left, false),
            $indent . $node->operator->value,
            $this->setOperand($node, $node->right, true),
            ...$this->closingClauses($node, $indent),
        ];

        return \implode($this->multiline() ? $this->linebreak : ' ', $clauses);
    }

    protected function setOperand(SetOpSelect $parent, SelectCommon $operand, bool $right): string
    {
        if ($operand instanceof SetOpSelect) {
            $own = $parent->operator->getPrecedence();
            $precedence = $operand->operator->getPrecedence();
            if ($precedence < $own || ($right && $precedence === $own)) {
                return $this->getIndent() . $this->parenthesized($operand);
            }
        }

        return $operand->dispatch($this);
    }

    public function walkColumnReference(ColumnReference $node): string
    {
        return $this->qualifiedName($node->parts);
    }

    protected function modifiers(ColumnsExpression $node): string
    {
        return \implode('', \array_map(static fn (string $sql): string => ' ' . $sql, $this->walkNodes($node->modifiers)));
    }

    public function walkStar(Star $node): string
    {
        $sql = ([] === $node->qualifier ? '' : $this->qualifiedName($node->qualifier) . '.') . '*';
        if (null !== $node->like) {
            $sql .= ($node->caseInsensitive ? ' ILIKE ' : ' LIKE ') . $this->string($node->like);
        }

        return $sql . $this->modifiers($node);
    }

    public function walkColumnsMatcher(ColumnsMatcher $node): string
    {
        return 'COLUMNS(' . $this->string($node->pattern) . ')' . $this->modifiers($node);
    }

    public function walkApplyModifier(ApplyModifier $node): string
    {
        return 'APPLY(' . $node->function->dispatch($this) . ')';
    }

    public function walkExceptModifier(ExceptModifier $node): string
    {
        return 'EXCEPT (' . \implode(', ', \array_map($this->identifier(...), $node->columns)) . ')';
    }

    public function walkReplaceModifier(ReplaceModifier $node): string
    {
        return 'REPLACE(' . $this->inline($node) . ')';
    }

    public function walkTargetElement(TargetElement $node): string
    {
        if (null === $node->alias) {
            return $node->expression->dispatch($this);
        }

        return $this->operand($node->expression, Precedence::Or) . ' AS ' . $this->identifier($node->alias);
    }

    public function walkNumericConstant(NumericConstant $node): string
    {
        return $node->value;
    }

    public function walkStringConstant(StringConstant $node): string
    {
        return $this->string($node->value);
    }

    public function walkKeywordConstant(KeywordConstant $node): string
    {
        return $node->name->value;
    }

    public function walkParameter(Parameter $node): string
    {
        return '{' . $node->name . ':' . $node->type . '}';
    }

    public function walkFunctionCall(FunctionCall $node): string
    {
        $sql = $this->identifier($node->name, false);
        if (null !== $node->parameters) {
            $sql .= '(' . $this->inline($node->parameters) . ')';
        }
        $sql .= '(' . ($node->distinct ? 'DISTINCT ' : '') . $this->inline($node->arguments) . ')';
        if (null !== $node->filter) {
            $sql .= ' FILTER (WHERE ' . $node->filter->dispatch($this) . ')';
        }
        if (null !== $node->over) {
            $sql .= ' OVER ' . $this->window($node->over);
        }

        return $sql;
    }

    public function walkLambdaExpression(LambdaExpression $node): string
    {
        $parameters = \implode(', ', \array_map($this->identifier(...), $node->parameters));

        return (1 === \count($node->parameters) ? $parameters : '(' . $parameters . ')')
            . ' -> ' . $this->operand($node->body, Precedence::Lambda);
    }

    public function walkOperatorExpression(OperatorExpression $node): string
    {
        $own = $node->getPrecedence();
        if (null === $node->left) {
            $argument = $this->operand($node->right, $own);
            // two minus signs in a row would begin a comment
            return $node->operator . (\in_array($argument[0], ['-', '+'], true) ? '(' . $argument . ')' : $argument);
        }
        $nonAssociative = Precedence::Comparison === $own;

        return $this->operand($node->left, $own, $nonAssociative)
            . ' ' . $node->operator . ' '
            . $this->operand($node->right, $own, true);
    }

    public function walkLogicalExpression(LogicalExpression $node): string
    {
        if (0 === \count($node)) {
            throw new InvalidArgumentException($node->operator->value . ' has no operands');
        }
        $parts = [];
        foreach ($node as $term) {
            $parts[] = $this->operand($term, $node->getPrecedence());
        }
        $line = \implode(' ' . $node->operator->value . ' ', $parts);
        if (!$this->multiline() || (\mb_strlen($line) <= $this->wrap && !\str_contains($line, $this->linebreak))) {
            return $line;
        }

        return \implode($this->linebreak . $this->getIndent() . $node->operator->value . ' ', $parts);
    }

    public function walkNotExpression(NotExpression $node): string
    {
        return 'NOT ' . $this->operand($node->argument, Precedence::Not);
    }

    public function walkIsNullExpression(IsNullExpression $node): string
    {
        return $this->operand($node->argument, Precedence::Comparison, true) . ($node->not ? ' IS NOT NULL' : ' IS NULL');
    }

    public function walkInExpression(InExpression $node): string
    {
        return $this->operand($node->left, Precedence::Comparison, true)
            . ($node->global ? ' GLOBAL' : '') . ($node->not ? ' NOT' : '') . ' IN '
            // a list of one value is still written in parentheses here, not as a call of tuple()
            . ($node->right instanceof TupleExpression && 0 < \count($node->right)
                ? '(' . $this->inline($node->right) . ')'
                : $this->operand($node->right, Precedence::Comparison, true));
    }

    public function walkBetweenExpression(BetweenExpression $node): string
    {
        return $this->operand($node->argument, Precedence::Comparison, true)
            . ($node->not ? ' NOT' : '') . ' BETWEEN '
            . $this->operand($node->left, Precedence::Comparison, true)
            . ' AND '
            . $this->operand($node->right, Precedence::Comparison, true);
    }

    public function walkPatternMatchingExpression(PatternMatchingExpression $node): string
    {
        return $this->operand($node->argument, Precedence::Comparison, true)
            . ' ' . $node->operator->value . ' '
            . $this->operand($node->pattern, Precedence::Comparison, true);
    }

    public function walkCaseExpression(CaseExpression $node): string
    {
        $parts = ['CASE'];
        if (null !== $node->argument) {
            $parts[] = $node->argument->dispatch($this);
        }
        foreach ($node as $when) {
            $parts[] = $when->dispatch($this);
        }
        if (null !== $node->else) {
            $parts[] = 'ELSE ' . $node->else->dispatch($this);
        }
        $parts[] = 'END';

        return \implode(' ', $parts);
    }

    public function walkWhenExpression(WhenExpression $node): string
    {
        return 'WHEN ' . $node->when->dispatch($this) . ' THEN ' . $node->then->dispatch($this);
    }

    public function walkCastExpression(CastExpression $node): string
    {
        return $node->operator
            ? $this->operand($node->argument, Precedence::Access) . '::' . $node->type
            : 'CAST(' . $node->argument->dispatch($this) . ' AS ' . $node->type . ')';
    }

    public function walkIntervalExpression(IntervalExpression $node): string
    {
        return 'INTERVAL ' . $this->operand($node->value, Precedence::Atom) . ' ' . $node->unit->value;
    }

    public function walkTupleExpression(TupleExpression $node): string
    {
        return (2 > \count($node) ? 'tuple(' : '(') . $this->inline($node) . ')';
    }

    public function walkArrayExpression(ArrayExpression $node): string
    {
        return '[' . $this->inline($node) . ']';
    }

    public function walkSubscriptExpression(SubscriptExpression $node): string
    {
        return $this->operand($node->argument, Precedence::Access) . '[' . $node->index->dispatch($this) . ']';
    }

    public function walkTupleElementExpression(TupleElementExpression $node): string
    {
        // a number followed by a dot would be read as one numeric literal
        $argument = $node->argument instanceof NumericConstant
            ? '(' . $node->argument->dispatch($this) . ')'
            : $this->operand($node->argument, Precedence::Access);

        return $argument . '.' . (\is_int($node->element) ? $node->element : $this->identifier($node->element));
    }

    public function walkSubselectExpression(SubselectExpression $node): string
    {
        return $this->parenthesized($node->statement);
    }

    public function walkExistsExpression(ExistsExpression $node): string
    {
        return 'EXISTS ' . $this->parenthesized($node->statement);
    }

    public function walkAliasedExpression(AliasedExpression $node): string
    {
        return $this->operand($node->expression, Precedence::Or) . ' AS ' . $this->identifier($node->alias);
    }

    protected function window(WindowDefinition $node): string
    {
        if (null !== $node->refName && 0 === \count($node->partition) && 0 === \count($node->order) && null === $node->frame) {
            return $this->identifier($node->refName);
        }
        $parts = [];
        if (null !== $node->refName) {
            $parts[] = $this->identifier($node->refName);
        }
        if (0 < \count($node->partition)) {
            $parts[] = 'PARTITION BY ' . $this->inline($node->partition);
        }
        if (0 < \count($node->order)) {
            $parts[] = 'ORDER BY ' . $this->inline($node->order);
        }
        if (null !== $node->frame) {
            $parts[] = $node->frame->dispatch($this);
        }

        return '(' . \implode(' ', $parts) . ')';
    }

    public function walkWindowDefinition(WindowDefinition $node): string
    {
        if (null === $node->name) {
            return $this->window($node);
        }
        $body = $this->window($node);

        return $this->identifier($node->name) . ' AS ' . ('(' === $body[0] ? $body : '(' . $body . ')');
    }

    public function walkWindowFrameClause(WindowFrameClause $node): string
    {
        return $node->mode->value . (
            null === $node->end
                ? ' ' . $node->start->dispatch($this)
                : ' BETWEEN ' . $node->start->dispatch($this) . ' AND ' . $node->end->dispatch($this)
        );
    }

    public function walkWindowFrameBound(WindowFrameBound $node): string
    {
        if (WindowFrameDirection::CurrentRow === $node->direction) {
            return $node->direction->value;
        }

        return (null === $node->value ? 'UNBOUNDED' : $this->operand($node->value, Precedence::Atom))
            . ' ' . $node->direction->value;
    }

    public function walkOrderByElement(OrderByElement $node): string
    {
        $sql = $this->operand($node->expression, Precedence::Or);
        if (null !== $node->direction) {
            $sql .= ' ' . $node->direction->value;
        }
        if (null !== $node->nulls) {
            $sql .= ' NULLS ' . $node->nulls->value;
        }
        if (null !== $node->collation) {
            $sql .= ' COLLATE ' . $this->string($node->collation);
        }
        if (null !== $node->fill) {
            $sql .= ' ' . $node->fill->dispatch($this);
        }

        return $sql;
    }

    public function walkWithFillClause(WithFillClause $node): string
    {
        $sql = 'WITH FILL';
        foreach (['FROM' => $node->from, 'TO' => $node->to, 'STEP' => $node->step, 'STALENESS' => $node->staleness] as $keyword => $value) {
            if (null !== $value) {
                $sql .= ' ' . $keyword . ' ' . $value->dispatch($this);
            }
        }

        return $sql;
    }

    public function walkInterpolateElement(InterpolateElement $node): string
    {
        return $this->identifier($node->column)
            . (null === $node->expression ? '' : ' AS ' . $node->expression->dispatch($this));
    }

    /**
     * @return list<string>
     */
    protected function orderByParts(OrderByClause $node): array
    {
        if ($node->all) {
            return ['ALL' . (null === $node->allDirection ? '' : ' ' . $node->allDirection->value)];
        }

        return $this->walkNodes($node);
    }

    protected function orderByTail(OrderByClause $node): string
    {
        if (null === $node->interpolate) {
            return '';
        }

        return ' INTERPOLATE' . (0 === \count($node->interpolate) ? '' : ' (' . $this->inline($node->interpolate) . ')');
    }

    /**
     * What follows ORDER BY
     */
    public function walkOrderByClause(OrderByClause $node): string
    {
        return \implode(', ', $this->orderByParts($node)) . $this->orderByTail($node);
    }

    protected function groupByTail(GroupByClause $node): string
    {
        if (!$node->all && 1 < \count($node)) {
            foreach ($node as $element) {
                if ($element instanceof GroupByElement) {
                    throw new InvalidArgumentException(
                        'ROLLUP(...), CUBE(...) and GROUPING SETS (...) can not stand in GROUP BY next to other elements'
                    );
                }
            }
        }

        return (null === $node->with ? '' : ' WITH ' . $node->with->value) . ($node->withTotals ? ' WITH TOTALS' : '');
    }

    /**
     * What follows GROUP BY
     */
    public function walkGroupByClause(GroupByClause $node): string
    {
        return ($node->all ? 'ALL' : $this->inline($node)) . $this->groupByTail($node);
    }

    public function walkCubeOrRollupClause(CubeOrRollupClause $node): string
    {
        return $node->type->value . '(' . $this->inline($node) . ')';
    }

    public function walkGroupingSetsClause(GroupingSetsClause $node): string
    {
        $sets = [];
        foreach ($node as $set) {
            $sets[] = '(' . $this->inline($set) . ')';
        }

        return 'GROUPING SETS (' . \implode(', ', $sets) . ')';
    }

    public function walkCommonTableExpression(CommonTableExpression $node): string
    {
        return $this->identifier($node->alias) . ' AS ' . ($node->materialized ? 'MATERIALIZED ' : '')
            . $this->parenthesized($node->statement);
    }

    /**
     * What follows WITH
     */
    public function walkWithClause(WithClause $node): string
    {
        return ($node->recursive ? 'RECURSIVE ' : '') . $this->inline($node);
    }

    public function walkWhereOrHavingClause(WhereOrHavingClause $node): string
    {
        return $node->condition?->dispatch($this) ?? '';
    }

    public function walkLimitByClause(LimitByClause $node): string
    {
        if (!$node->all && 0 === \count($node->by)) {
            throw new InvalidArgumentException('LIMIT BY needs expressions or ALL');
        }

        return 'LIMIT ' . $node->limit->dispatch($this)
            . (null === $node->offset ? '' : ' OFFSET ' . $node->offset->dispatch($this))
            . ' BY ' . ($node->all ? 'ALL' : $this->inline($node->by));
    }

    public function walkSetting(Setting $node): string
    {
        return $this->identifier($node->name) . ' = ' . $node->value->dispatch($this);
    }

    public function walkIntoOutfileClause(IntoOutfileClause $node): string
    {
        $sql = 'INTO OUTFILE ' . $this->string($node->file);
        // the parser wants the mode before AND STDOUT, whatever the synopsis of the documentation says
        if (null !== $node->mode) {
            $sql .= ' ' . $node->mode->value;
        }
        if ($node->andStdout) {
            $sql .= ' AND STDOUT';
        }
        if (null !== $node->compression) {
            $sql .= ' COMPRESSION ' . $this->string($node->compression);
            if (null !== $node->level) {
                $sql .= ' LEVEL ' . $node->level;
            }
        }

        return $sql;
    }

    public function walkTableReference(TableReference $node): string
    {
        return $this->qualifiedName($node->name)
            . (null === $node->alias ? '' : ' AS ' . $this->identifier($node->alias))
            . ($node->final ? ' FINAL' : '')
            . (null === $node->sample ? '' : ' ' . $node->sample->dispatch($this));
    }

    public function walkSampleClause(SampleClause $node): string
    {
        return 'SAMPLE ' . $node->ratio->dispatch($this)
            . (null === $node->offset ? '' : ' OFFSET ' . $node->offset->dispatch($this));
    }

    public function walkTableFunction(TableFunction $node): string
    {
        return $node->function->dispatch($this) . (null === $node->alias ? '' : ' AS ' . $this->identifier($node->alias));
    }

    public function walkSubselect(Subselect $node): string
    {
        return $this->parenthesized($node->statement)
            . (null === $node->alias ? '' : ' AS ' . $this->identifier($node->alias));
    }

    /**
     * What separates a joined element from what it is joined to
     */
    protected function joinSeparator(): string
    {
        return $this->multiline() ? $this->linebreak . $this->getIndent() : ' ';
    }

    public function walkJoinExpression(JoinExpression $node): string
    {
        $keywords = [];
        if ($node->global) {
            $keywords[] = 'GLOBAL';
        }
        $after = \in_array($node->strictness, [JoinStrictness::Semi, JoinStrictness::Anti], true);
        if (null !== $node->strictness && !$after) {
            $keywords[] = $node->strictness->value;
        }
        $keywords[] = $node->type->value;
        if ($after) {
            $keywords[] = $node->strictness->value;
        }
        $keywords[] = 'JOIN';

        $right = $node->right->dispatch($this);
        if ($node->right instanceof JoinExpression || $node->right instanceof ArrayJoinExpression) {
            $right = '(' . $right . ')';
        }
        $sql = $node->left->dispatch($this) . $this->joinSeparator() . \implode(' ', $keywords) . ' ' . $right;

        $keyless = \in_array($node->type, [JoinType::Cross, JoinType::Paste], true);
        if (null !== $node->on && [] !== $node->using) {
            throw new InvalidArgumentException('A join has either ON or USING, not both');
        }
        if ($keyless && (null !== $node->on || [] !== $node->using)) {
            throw new InvalidArgumentException($node->type->value . ' JOIN has neither ON nor USING');
        }
        if (null !== $node->on) {
            $this->indentLevel++;
            $sql .= ' ON ' . $node->on->dispatch($this);
            $this->indentLevel--;
        } elseif ([] !== $node->using) {
            $sql .= ' USING (' . \implode(', ', \array_map($this->identifier(...), $node->using)) . ')';
        }

        return $sql;
    }

    public function walkArrayJoinExpression(ArrayJoinExpression $node): string
    {
        if (0 === \count($node->expressions)) {
            throw new InvalidArgumentException('ARRAY JOIN needs at least one expression');
        }

        return $node->left->dispatch($this) . $this->joinSeparator()
            . ($node->leftJoin ? 'LEFT ' : '') . 'ARRAY JOIN ' . $this->inline($node->expressions);
    }

    /**
     * @return list<string> the elements of the list, each written as SQL
     */
    public function walkGenericNodeList(NodeList $list): array
    {
        return $this->walkNodes($list);
    }
}
