<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPosition\Patterns\Tree;

/**
 * Composite Pattern: đại diện cho một node trong cây cấp bậc kho
 * (warehouse > shelf > position). Mỗi node có thể chứa các node con,
 * hỗ trợ duyệt và truy vấn tồn kho theo từng cấp bậc.
 *
 * @implements \IteratorAggregate<array<string, mixed>>
 */
final class WarehouseTree implements \IteratorAggregate
{
    /** @var array<string, mixed> */
    private array $node;

    /** @var list<self> */
    private array $children = [];

    /**
     * @param array<string, mixed> $node
     */
    public function __construct(array $node)
    {
        $this->node = $node;
    }

    public function addChild(self $child): void
    {
        $this->children[] = $child;
    }

    /** @return list<self> */
    public function getChildren(): array
    {
        return $this->children;
    }

    /** @return array<string, mixed> */
    public function getNode(): array
    {
        return $this->node;
    }

    public function getId(): string
    {
        return (string) ($this->node['id'] ?? '');
    }

    public function getType(): string
    {
        return (string) ($this->node['type'] ?? 'position');
    }

    public function getCode(): string
    {
        return (string) ($this->node['code'] ?? '');
    }

    public function getName(): string
    {
        return (string) ($this->node['name'] ?? '');
    }

    public function isLeaf(): bool
    {
        return $this->children === [];
    }

    /**
     * Duyệt toàn bộ cây và gọi callback cho mỗi node.
     *
     * @param callable(self): void $visitor
     */
    public function traverse(callable $visitor): void
    {
        $visitor($this);
        foreach ($this->children as $child) {
            $child->traverse($visitor);
        }
    }

    /**
     * Tìm node theo id trong toàn bộ cây.
     *
     * @return self|null
     */
    public function find(string $id): ?self
    {
        if ($this->getId() === $id) {
            return $this;
        }

        foreach ($this->children as $child) {
            $found = $child->find($id);
            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    /**
     * @return \ArrayIterator<int, array<string, mixed>>
     */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator([$this->node, ...$this->flattenChildren()]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function flattenChildren(): array
    {
        $result = [];
        foreach ($this->children as $child) {
            $result[] = $child->getNode();
            $result = array_merge($result, $child->flattenChildren());
        }

        return $result;
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->getId(),
            'type' => $this->getType(),
            'code' => $this->getCode(),
            'name' => $this->getName(),
            'children' => array_map(fn (self $c) => $c->jsonSerialize(), $this->children),
        ];
    }
}
