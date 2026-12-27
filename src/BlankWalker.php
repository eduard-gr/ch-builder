<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder;

use Trackpoint\ClickHouseBuilder\Node\ApplyModifier;
use Trackpoint\ClickHouseBuilder\Node\ColumnReference;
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
use Trackpoint\ClickHouseBuilder\Node\GroupingSetsClause;
use Trackpoint\ClickHouseBuilder\Node\InterpolateElement;
use Trackpoint\ClickHouseBuilder\Node\IntoOutfileClause;
use Trackpoint\ClickHouseBuilder\Node\LimitByClause;
use Trackpoint\ClickHouseBuilder\Node\NodeList;
use Trackpoint\ClickHouseBuilder\Node\OrderByClause;
use Trackpoint\ClickHouseBuilder\Node\OrderByElement;
use Trackpoint\ClickHouseBuilder\Node\ReplaceModifier;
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
 * A walker that visits every node and does nothing. Extend it and override the methods of the nodes
 * you are interested in (to collect the parameters of a query, to replace nodes, ...).
 */
abstract class BlankWalker implements TreeWalker
{
    protected function walkChildren(Node $node): null
    {
        foreach ($node->getChildNodes() as $child) {
            $child->dispatch($this);
        }

        return null;
    }

    public function walkSelectStatement(Select $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkSetOpSelectStatement(SetOpSelect $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkApplyModifier(ApplyModifier $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkColumnReference(ColumnReference $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkColumnsMatcher(ColumnsMatcher $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkCommonTableExpression(CommonTableExpression $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkCubeOrRollupClause(CubeOrRollupClause $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkExceptModifier(ExceptModifier $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkAliasedExpression(AliasedExpression $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkArrayExpression(ArrayExpression $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkBetweenExpression(BetweenExpression $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkCaseExpression(CaseExpression $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkCastExpression(CastExpression $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkExistsExpression(ExistsExpression $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkInExpression(InExpression $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkIntervalExpression(IntervalExpression $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkIsNullExpression(IsNullExpression $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkKeywordConstant(KeywordConstant $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkLambdaExpression(LambdaExpression $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkLogicalExpression(LogicalExpression $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkNotExpression(NotExpression $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkNumericConstant(NumericConstant $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkOperatorExpression(OperatorExpression $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkParameter(Parameter $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkPatternMatchingExpression(PatternMatchingExpression $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkStringConstant(StringConstant $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkSubscriptExpression(SubscriptExpression $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkSubselectExpression(SubselectExpression $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkTupleElementExpression(TupleElementExpression $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkTupleExpression(TupleExpression $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkWhenExpression(WhenExpression $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkArrayJoinExpression(ArrayJoinExpression $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkJoinExpression(JoinExpression $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkSampleClause(SampleClause $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkSubselect(Subselect $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkTableFunction(TableFunction $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkTableReference(TableReference $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkFunctionCall(FunctionCall $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkGroupByClause(GroupByClause $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkGroupingSetsClause(GroupingSetsClause $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkInterpolateElement(InterpolateElement $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkIntoOutfileClause(IntoOutfileClause $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkLimitByClause(LimitByClause $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkOrderByClause(OrderByClause $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkOrderByElement(OrderByElement $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkReplaceModifier(ReplaceModifier $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkSetting(Setting $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkStar(Star $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkTargetElement(TargetElement $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkWhereOrHavingClause(WhereOrHavingClause $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkWindowDefinition(WindowDefinition $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkWindowFrameBound(WindowFrameBound $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkWindowFrameClause(WindowFrameClause $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkWithClause(WithClause $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkWithFillClause(WithFillClause $node): mixed
    {
        return $this->walkChildren($node);
    }

    public function walkGenericNodeList(NodeList $list): mixed
    {
        return $this->walkChildren($list);
    }
}
