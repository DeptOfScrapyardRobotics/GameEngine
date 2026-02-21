<?php

namespace ScrapyardIO\Libraries\GameEngine\Nodes;

use ScrapyardIO\Libraries\GameEngine\Enums\Notification;
use ScrapyardIO\Libraries\GameEngine\SceneTree;

abstract class Node
{
    protected ?Node $parent = null;

    /** @var Node[] */
    protected array $children = [];

    protected ?SceneTree $tree = null;

    protected bool $ready = false;

    protected bool $inside_tree = false;

    /**
     * @return Node|null
     */
    public function getParent(): ?Node { return $this->parent; }

    /** @return Node[] */
    public function getChildren(): array { return $this->children; }

    /**
     * @return bool
     */
    public function isInsideTree(): bool { return $this->inside_tree; }

    protected function _notification(Notification $what): void {}

    /** Override in subclasses. Called every frame. */
    public function _process(float $delta): void {}

    /** Override in CollisionObject2D and subclasses. Called before _process each frame. */
    public function _physicsProcess(float $delta): void {}

    /** Called by tree during physics pass. */
    public function _physicsProcessInternal(float $delta): void
    {
        if (SceneTree::isDebug() && SceneTree::getFrame() <= 3) {
            $depth = 0;
            $n = $this;
            while ($n->parent) { $depth++; $n = $n->parent; }
            $z = $this instanceof CanvasItem ? ' z=' . $this->getZIndex() : '';
            error_log(sprintf("[PHYSICS] %s %s%s", str_repeat('  ', $depth), (new \ReflectionClass($this))->getShortName(), $z));
        }
        $this->_physicsProcess($delta);
        foreach ($this->children as $child) {
            $child->_physicsProcessInternal($delta);
        }
    }

    public function _enterTree(SceneTree $tree): void
    {
        $this->tree = $tree;
        $this->inside_tree = true;

        foreach ($this->children as $child) {
            $child->_enterTree($tree);
        }

        $this->_notification(Notification::ENTER_TREE);

        if ($this->parent === null || $this->parent->ready) {
            $this->_propagateReady();
        }
    }

    public function _exitTree(): void
    {
        foreach (array_reverse($this->children) as $child) {
            $child->_exitTree();
        }
        $this->_notification(Notification::EXIT_TREE);

        $this->inside_tree = false;
        $this->tree = null;
        $this->ready = false;
    }

    protected function _propagateReady(): void
    {
        foreach ($this->children as $child) {
            $child->_propagateReady();
        }
        $this->ready = true;
        $this->_notification(Notification::READY);
    }

    /** Called by tree during process pass. */
    public function _processInternal(float $delta): void
    {
        $this->_process($delta);
        foreach ($this->children as $child) {
            $child->_processInternal($delta);
        }
    }

    public function addChild(Node $child): static
    {
        if ($child->parent !== null) {
            throw new \InvalidArgumentException('Node already has a parent.');
        }
        $child->parent = $this;
        $this->children[] = $child;

        if ($this->tree !== null) {
            $child->_enterTree($this->tree);
        }
        return $this;
    }

    public function removeChild(Node $child): static
    {
        $idx = array_search($child, $this->children, true);
        if ($idx !== false) {
            $child->_exitTree();
            $child->parent = null;
            array_splice($this->children, $idx, 1);
        }
        return $this;
    }
}
