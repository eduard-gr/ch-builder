<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder;

/**
 * A node of the tree that represents a query
 */
interface Node
{
    /**
     * Double dispatch: calls the method of the walker that handles this kind of node
     */
    public function dispatch(TreeWalker $walker): mixed;

    /**
     * Links the node to its parent. Called by the parent, not by the user of the library
     */
    public function setParentNode(?Node $parent): void;

    public function getParentNode(): ?Node;

    /**
     * Puts the new node in place of a child
     *
     * @return Node|null the node that now stands in the tree, null when $oldChild is not a child of this node
     */
    public function replaceChild(Node $oldChild, Node $newChild): ?Node;

    /**
     * Removes a child (an optional property becomes null, a list loses the element)
     *
     * @return Node|null the removed node, null when $child is not a child of this node
     */
    public function removeChild(Node $child): ?Node;

    /**
     * @return list<Node>
     */
    public function getChildNodes(): array;
}
