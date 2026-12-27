<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Exception\InvalidArgumentException;
use Trackpoint\ClickHouseBuilder\Node;
use Trackpoint\ClickHouseBuilder\TreeWalker;

/**
 * A list of nodes that behaves like an array
 *
 * @template T of Node
 * @implements \ArrayAccess<int|string, T>
 * @implements \IteratorAggregate<int|string, T>
 */
abstract class NodeList extends GenericNode implements \ArrayAccess, \Countable, \IteratorAggregate
{
    /** @var array<int|string, T> */
    protected array $offsets = [];

    /**
     * @param iterable<mixed> $list
     */
    public function __construct(iterable $list = [])
    {
        $this->merge($list);
    }

    /**
     * @return list<class-string<Node>> the classes and interfaces an element may be an instance of
     */
    abstract protected static function allowedElementClasses(): array;

    /**
     * Converts what was given to the list into its element or refuses it
     *
     * @return T
     */
    protected function prepareElement(mixed $value): Node
    {
        foreach (static::allowedElementClasses() as $class) {
            if ($value instanceof $class) {
                /** @var T $value */
                return $value;
            }
        }

        throw new InvalidArgumentException(\sprintf(
            '%s accepts only instances of %s, %s given',
            static::class,
            \implode(' or ', static::allowedElementClasses()),
            \get_debug_type($value)
        ));
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->offsets[$offset]);
    }

    /**
     * @return T
     */
    public function offsetGet(mixed $offset): Node
    {
        return $this->offsets[$offset]
            ?? throw new InvalidArgumentException(\sprintf('Undefined offset %s', (string) $offset));
    }

    /**
     * @param int|string|null $offset
     * @param mixed $value an element, or what prepareElement() of the list turns into one
     */
    public function offsetSet(mixed $offset, mixed $value): void
    {
        $element = $this->prepareElement($value);
        if (null === $offset) {
            $this->offsets[] = $this->adopt(null, $element);
        } else {
            $this->offsets[$offset] = $this->adopt($this->offsets[$offset] ?? null, $element);
        }
    }

    public function offsetUnset(mixed $offset): void
    {
        if (isset($this->offsets[$offset])) {
            $this->adopt($this->offsets[$offset], null);
            unset($this->offsets[$offset]);
        }
    }

    public function count(): int
    {
        return \count($this->offsets);
    }

    /**
     * @return \ArrayIterator<int|string, T>
     */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->offsets);
    }

    /**
     * Appends the elements of the given lists
     *
     * @param iterable<mixed> ...$lists
     * @return $this
     */
    public function merge(iterable ...$lists): static
    {
        foreach ($lists as $list) {
            foreach ($list as $key => $value) {
                if (\is_string($key)) {
                    $this[$key] = $value;
                } else {
                    $this[] = $value;
                }
            }
        }

        return $this;
    }

    /**
     * Replaces the elements of the list with the given ones
     *
     * @param iterable<mixed> $list
     * @return $this
     */
    public function replace(iterable $list): static
    {
        // a list may be replaced with a part of itself
        $list = \is_array($list) ? $list : \iterator_to_array($list);
        foreach (\array_keys($this->offsets) as $offset) {
            $this->offsetUnset($offset);
        }
        // numbering starts anew
        $this->offsets = [];

        $this->merge($list);

        return $this;
    }

    public function dispatch(TreeWalker $walker): mixed
    {
        return $walker->walkGenericNodeList($this);
    }

    public function getChildNodes(): array
    {
        return [...\array_values($this->offsets), ...parent::getChildNodes()];
    }

    public function __clone()
    {
        parent::__clone();
        foreach ($this->offsets as &$element) {
            $element = clone $element;
            $element->setParentNode($this);
        }
    }

    public function replaceChild(Node $oldChild, Node $newChild): ?Node
    {
        if (false !== ($offset = \array_search($oldChild, $this->offsets, true))) {
            $this[$offset] = $newChild;

            return $this->offsets[$offset];
        }

        return parent::replaceChild($oldChild, $newChild);
    }

    public function removeChild(Node $child): ?Node
    {
        if (false !== ($offset = \array_search($child, $this->offsets, true))) {
            unset($this[$offset]);

            return $child;
        }

        return parent::removeChild($child);
    }
}
