<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Exception\InvalidArgumentException;
use Trackpoint\ClickHouseBuilder\Node;

/**
 * Base class of the nodes.
 *
 * A child node is a public property with a set hook that passes the value through adoptProperty(), which keeps
 * the link to the parent. A node stands in one place of the tree only: a node that already has a parent
 * is cloned when it is put somewhere else, so one object may be given to several places safely.
 */
abstract class GenericNode implements Node
{
    /** @var \WeakReference<Node>|null */
    private ?\WeakReference $parentNode = null;

    /** @var array<class-string, array<string, \ReflectionProperty>> */
    private static array $nodeProperties = [];

    public function setParentNode(?Node $parent): void
    {
        $this->parentNode = null === $parent ? null : \WeakReference::create($parent);
    }

    public function getParentNode(): ?Node
    {
        return $this->parentNode?->get();
    }

    /**
     * Makes the node a child of this one and releases the node it replaces
     *
     * @template T of Node|null
     * @param T $new
     * @return T the node to keep: $new itself, or its clone when $new already stands somewhere in a tree
     */
    protected function adopt(?Node $old, ?Node $new): ?Node
    {
        if ($old === $new) {
            return $new;
        }
        if (null !== $new) {
            if (null !== $new->getParentNode() || $this->isSelfOrAncestor($new)) {
                $new = clone $new;
            }
            $new->setParentNode($this);
        }
        if (null !== $old && $old->getParentNode() === $this) {
            $old->setParentNode(null);
        }

        return $new;
    }

    /**
     * For the set hook of a property that holds a child: adopts the new value and releases the present one
     *
     * @template T of Node|null
     * @param T $new
     * @return T
     */
    protected function adoptProperty(string $property, ?Node $new): ?Node
    {
        return $this->adopt($this->currentChild($property), $new);
    }

    /**
     * For the set hook of a property that holds a list: takes the list itself or builds one from the given elements
     *
     * @template L of NodeList
     * @param class-string<L> $class
     * @param iterable<mixed> $value
     * @return L
     */
    protected function adoptListProperty(string $property, string $class, iterable $value): NodeList
    {
        $list = $value instanceof $class && $value::class === $class ? $value : new $class($value);

        return $this->adopt($this->currentChild($property), $list);
    }

    /**
     * The node a property holds now; a set hook can not ask the property itself while it is not initialized
     */
    private function currentChild(string $property): ?Node
    {
        $reflection = $this->properties()[$property];
        $value = $reflection->isInitialized($this) ? $reflection->getRawValue($this) : null;

        return $value instanceof Node ? $value : null;
    }

    /**
     * Puts the node built by the factory (a join, a set operation) into the place this node stands in.
     * The factory is expected to make this node a child of what it builds.
     *
     * @template W of Node
     * @param \Closure(): W $factory
     * @return W
     */
    protected function wrapSelf(\Closure $factory): Node
    {
        if (null === ($parent = $this->getParentNode())) {
            return $factory();
        }
        $this->setParentNode(null);
        $wrapper = $factory();
        // the wrapper is new and has no parent, so it is put into the tree itself, not as a copy
        $parent->replaceChild($this, $wrapper);

        return $wrapper;
    }

    private function isSelfOrAncestor(Node $node): bool
    {
        for ($current = $this; null !== $current; $current = $current->getParentNode()) {
            if ($current === $node) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, \ReflectionProperty> the properties that may hold a child node, by name
     */
    private function properties(): array
    {
        if (!isset(self::$nodeProperties[static::class])) {
            $properties = [];
            foreach ((new \ReflectionClass($this))->getProperties() as $property) {
                if (
                    !$property->isStatic()
                    && !$property->isVirtual()
                    && self::class !== $property->getDeclaringClass()->getName()
                ) {
                    $properties[$property->getName()] = $property;
                }
            }
            self::$nodeProperties[static::class] = $properties;
        }

        return self::$nodeProperties[static::class];
    }

    public function getChildNodes(): array
    {
        $children = [];
        foreach ($this->properties() as $property) {
            if ($property->isInitialized($this) && ($value = $property->getRawValue($this)) instanceof Node) {
                $children[] = $value;
            }
        }

        return $children;
    }

    /**
     * A clone is a deep copy that stands outside any tree
     */
    public function __clone()
    {
        $this->parentNode = null;
        foreach ($this->properties() as $property) {
            if ($property->isInitialized($this) && ($value = $property->getRawValue($this)) instanceof Node) {
                $child = clone $value;
                $child->setParentNode($this);
                $property->setRawValue($this, $child);
            }
        }
    }

    public function replaceChild(Node $oldChild, Node $newChild): ?Node
    {
        foreach ($this->properties() as $property) {
            if ($property->isInitialized($this) && $property->getRawValue($this) === $oldChild) {
                try {
                    $this->{$property->getName()} = $newChild;
                } catch (\TypeError $e) {
                    throw new InvalidArgumentException(\sprintf(
                        'Property %s of %s does not accept %s',
                        $property->getName(),
                        static::class,
                        $newChild::class
                    ), 0, $e);
                }

                return $this->currentChild($property->getName());
            }
        }

        return null;
    }

    public function removeChild(Node $child): ?Node
    {
        foreach ($this->properties() as $property) {
            if ($property->isInitialized($this) && $property->getRawValue($this) === $child) {
                try {
                    $this->{$property->getName()} = null;
                } catch (\TypeError $e) {
                    throw new InvalidArgumentException(\sprintf(
                        'Property %s of %s is required and can not be removed',
                        $property->getName(),
                        static::class
                    ), 0, $e);
                }

                return $child;
            }
        }

        return null;
    }
}
