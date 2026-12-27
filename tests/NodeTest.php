<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Tests;

use Trackpoint\ClickHouseBuilder\BlankWalker;
use Trackpoint\ClickHouseBuilder\Exception\InvalidArgumentException;
use Trackpoint\ClickHouseBuilder\Expression as E;
use Trackpoint\ClickHouseBuilder\Node\Expression\Parameter;
use Trackpoint\ClickHouseBuilder\Node\ExpressionList;
use Trackpoint\ClickHouseBuilder\Node\OrderByElement;
use Trackpoint\ClickHouseBuilder\Node\TargetElement;
use Trackpoint\ClickHouseBuilder\Select;

/**
 * How the tree itself behaves: parents, copies, replacement of nodes, lists
 */
class NodeTest extends SqlTestCase
{
    public function testChildKnowsItsParent(): void
    {
        $left = E::column('a');
        $equals = E::equals($left, 1);

        self::assertSame($equals, $left->getParentNode());
        self::assertNull($equals->getParentNode());

        $select = new Select([E::star()]);
        $select->where->and($equals);
        self::assertSame($select->where, $equals->getParentNode());
        self::assertSame($select, $select->where->getParentNode());
    }

    public function testNodeUsedTwiceIsCopied(): void
    {
        $column = E::column('t', 'id');
        $first = E::equals($column, 1);
        $second = E::equals($column, 2);

        self::assertSame($column, $first->left);
        self::assertNotSame($column, $second->left);
        self::assertSame($second, $second->left->getParentNode());
        self::assertSql('t.id = 1 OR t.id = 2', E::or($first, $second));
    }

    public function testReplacedChildIsReleased(): void
    {
        $equals = E::equals(E::column('a'), 1);
        $old = $equals->left;
        $equals->left = E::column('b');

        self::assertNull($old->getParentNode());
        self::assertSql('b = 1', $equals);
    }

    public function testCloneIsDeep(): void
    {
        $select = new Select([E::column('a')]);
        $select->from[] = E::table('t');
        $select->where->and(E::equals(E::column('a'), 1));

        $copy = clone $select;
        $copy->where->and(E::equals(E::column('b'), 2));
        $copy->list[] = E::column('b');

        self::assertNull($copy->getParentNode());
        self::assertSame($copy, $copy->where->getParentNode());
        self::assertSame($copy->list, $copy->list[0]->getParentNode());
        self::assertSql('SELECT a FROM t WHERE a = 1', $select);
        self::assertSql('SELECT a, b FROM t WHERE a = 1 AND b = 2', $copy);
    }

    public function testStatementInsideItselfIsCopied(): void
    {
        $select = new Select([E::column('a')]);
        $select->from[] = E::table('t');
        $select->where->and(E::in(E::column('a'), $select));

        self::assertSql('SELECT a FROM t WHERE a IN (SELECT a FROM t)', $select);
    }

    public function testReplaceChild(): void
    {
        $equals = E::equals(E::column('a'), 1);
        $standing = $equals->replaceChild($equals->right, E::literal(2));

        self::assertSame($equals->right, $standing);
        self::assertSql('a = 2', $equals);
        self::assertNull($equals->replaceChild(E::column('x'), E::column('y')));
    }

    public function testReplaceChildOfAList(): void
    {
        $select = new Select([E::column('a'), E::column('b')]);
        $select->list->replaceChild($select->list[1], new TargetElement(E::column('c')));

        self::assertSql('SELECT a, c', $select);
    }

    public function testReplaceChildChecksTheType(): void
    {
        $select = new Select([E::column('a')]);

        $this->expectException(InvalidArgumentException::class);
        $select->list->replaceChild($select->list[0], E::table('t'));
    }

    public function testRemoveChild(): void
    {
        $select = new Select([E::column('a'), E::column('b')]);
        $select->limit = 5;
        $select->removeChild($select->limit);
        $select->list->removeChild($select->list[0]);

        self::assertSql('SELECT b', $select);
    }

    public function testRequiredChildIsNotRemoved(): void
    {
        $equals = E::equals(E::column('a'), 1);

        $this->expectException(InvalidArgumentException::class);
        $equals->removeChild($equals->right);
    }

    public function testListBehavesLikeAnArray(): void
    {
        $list = new ExpressionList([E::column('a'), 1]);
        $list[] = 'text';
        $list[0] = E::column('b');
        unset($list[1]);

        self::assertCount(2, $list);
        self::assertTrue(isset($list[2]));
        self::assertFalse(isset($list[1]));
        self::assertSame(["b", "'text'"], \array_map(self::sql(...), \iterator_to_array($list, false)));

        $list->replace([E::column('c')]);
        self::assertCount(1, $list);
        self::assertSql('c', $list[0]);
    }

    public function testListRefusesAForeignElement(): void
    {
        $select = new Select([E::column('a')]);

        $this->expectException(InvalidArgumentException::class);
        $select->from[] = E::column('t');
    }

    public function testListsWrapBareExpressions(): void
    {
        $select = new Select([E::column('a')]);
        $select->order[] = E::column('a');

        self::assertInstanceOf(TargetElement::class, $select->list[0]);
        self::assertInstanceOf(OrderByElement::class, $select->order[0]);
    }

    public function testBlankWalkerVisitsEveryNode(): void
    {
        $inner = new Select([E::column('id')]);
        $inner->from[] = E::table('u');
        $inner->where->and(E::equals(E::column('kind'), E::parameter('KIND', 'String')));

        $select = new Select([E::call('toDate', E::parameter('DAY', 'DateTime'))]);
        $select->from[] = E::table('t')->join(E::table('v'), on: E::equals(E::column('v', 'x'), E::parameter('X', 'Int32')));
        $select->where->and(E::in(E::column('id'), $inner));
        $select->limit = E::parameter('LIMIT', 'UInt32');

        $walker = new class extends BlankWalker {
            /** @var array<string, string> */
            public array $parameters = [];

            public function walkParameter(Parameter $node): mixed
            {
                $this->parameters[$node->name] = $node->type;

                return null;
            }
        };
        $select->dispatch($walker);

        self::assertSame(
            ['DAY' => 'DateTime', 'X' => 'Int32', 'KIND' => 'String', 'LIMIT' => 'UInt32'],
            $walker->parameters
        );
    }
}
