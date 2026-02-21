<?php

namespace ScrapyardIO\Libraries\GameEngine\Nodes\Node2D;

use ScrapyardIO\Libraries\GameEngine\Nodes\Node;
use ScrapyardIO\Libraries\GameEngine\Nodes\Control;
use ScrapyardIO\Libraries\GameEngine\Nodes\CanvasItem;
use ScrapyardIO\Libraries\GameEngine\Nodes\Node2D as BaseNode2D;

/**
 * Node2D with collision bounds. Clamps child positions to stay within bounds.
 * Godot: CollisionObject2D is base for physics bodies and areas.
 */
class CollisionObject2D extends BaseNode2D
{
    protected bool $clear_each_frame = false;

    public function setClearEachFrame(bool $clear): static
    {
        $this->clear_each_frame = $clear;
        return $this;
    }

    protected function _draw(): void
    {
        if ($this->clear_each_frame) {
            $this->fillRect(0, 0, $this->width(), $this->height(), 0);
        }
    }

    public function _physicsProcess(float $delta): void
    {
        // Override in subclasses (PhysicsObject2D, CharacterBody2D) for movement
    }

    /**
     * Update child position with clamping to collision bounds.
     * Call from CharacterBody2D/PhysicsObject2D when moving.
     */
    public function updateChildPosition(Node $child, int $x, int $y): void
    {
        if (!($child instanceof BaseNode2D || $child instanceof Control)) {
            return;
        }

        $child_width = $child instanceof CanvasItem ? $child->buffer()->viewportWidth() : 0;
        $child_height = $child instanceof CanvasItem ? $child->buffer()->viewportHeight() : 0;

        $clamped_x = max(0, min($x, $this->width() - $child_width));
        $clamped_y = max(0, min($y, $this->height() - $child_height));

        $child->setPosition($clamped_x, $clamped_y);
    }
}
