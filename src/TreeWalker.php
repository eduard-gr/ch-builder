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
 * A visitor of the tree: one method per kind of node, called by Node::dispatch()
 */
interface TreeWalker
{
    public function walkSelectStatement(Select $node): mixed;

    public function walkSetOpSelectStatement(SetOpSelect $node): mixed;

    public function walkApplyModifier(ApplyModifier $node): mixed;

    public function walkColumnReference(ColumnReference $node): mixed;

    public function walkColumnsMatcher(ColumnsMatcher $node): mixed;

    public function walkCommonTableExpression(CommonTableExpression $node): mixed;

    public function walkCubeOrRollupClause(CubeOrRollupClause $node): mixed;

    public function walkExceptModifier(ExceptModifier $node): mixed;

    public function walkAliasedExpression(AliasedExpression $node): mixed;

    public function walkArrayExpression(ArrayExpression $node): mixed;

    public function walkBetweenExpression(BetweenExpression $node): mixed;

    public function walkCaseExpression(CaseExpression $node): mixed;

    public function walkCastExpression(CastExpression $node): mixed;

    public function walkExistsExpression(ExistsExpression $node): mixed;

    public function walkInExpression(InExpression $node): mixed;

    public function walkIntervalExpression(IntervalExpression $node): mixed;

    public function walkIsNullExpression(IsNullExpression $node): mixed;

    public function walkKeywordConstant(KeywordConstant $node): mixed;

    public function walkLambdaExpression(LambdaExpression $node): mixed;

    public function walkLogicalExpression(LogicalExpression $node): mixed;

    public function walkNotExpression(NotExpression $node): mixed;

    public function walkNumericConstant(NumericConstant $node): mixed;

    public function walkOperatorExpression(OperatorExpression $node): mixed;

    public function walkParameter(Parameter $node): mixed;

    public function walkPatternMatchingExpression(PatternMatchingExpression $node): mixed;

    public function walkStringConstant(StringConstant $node): mixed;

    public function walkSubscriptExpression(SubscriptExpression $node): mixed;

    public function walkSubselectExpression(SubselectExpression $node): mixed;

    public function walkTupleElementExpression(TupleElementExpression $node): mixed;

    public function walkTupleExpression(TupleExpression $node): mixed;

    public function walkWhenExpression(WhenExpression $node): mixed;

    public function walkArrayJoinExpression(ArrayJoinExpression $node): mixed;

    public function walkJoinExpression(JoinExpression $node): mixed;

    public function walkSampleClause(SampleClause $node): mixed;

    public function walkSubselect(Subselect $node): mixed;

    public function walkTableFunction(TableFunction $node): mixed;

    public function walkTableReference(TableReference $node): mixed;

    public function walkFunctionCall(FunctionCall $node): mixed;

    public function walkGroupByClause(GroupByClause $node): mixed;

    public function walkGroupingSetsClause(GroupingSetsClause $node): mixed;

    public function walkInterpolateElement(InterpolateElement $node): mixed;

    public function walkIntoOutfileClause(IntoOutfileClause $node): mixed;

    public function walkLimitByClause(LimitByClause $node): mixed;

    public function walkOrderByClause(OrderByClause $node): mixed;

    public function walkOrderByElement(OrderByElement $node): mixed;

    public function walkReplaceModifier(ReplaceModifier $node): mixed;

    public function walkSetting(Setting $node): mixed;

    public function walkStar(Star $node): mixed;

    public function walkTargetElement(TargetElement $node): mixed;

    public function walkWhereOrHavingClause(WhereOrHavingClause $node): mixed;

    public function walkWindowDefinition(WindowDefinition $node): mixed;

    public function walkWindowFrameBound(WindowFrameBound $node): mixed;

    public function walkWindowFrameClause(WindowFrameClause $node): mixed;

    public function walkWithClause(WithClause $node): mixed;

    public function walkWithFillClause(WithFillClause $node): mixed;

    /**
     * A list that has no method of its own
     *
     * @param NodeList<covariant Node> $list
     */
    public function walkGenericNodeList(NodeList $list): mixed;
}
