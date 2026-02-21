<?php

namespace ScrapyardIO\Libraries\GameEngine\Nodes\Node2D;

use ScrapyardIO\Libraries\GameEngine\Nodes\Node2D\CollisionObject2D;

/**
 * CollisionObject2D with velocity for physics simulation.
 * Godot: PhysicsBody2D adds velocity, forces; RigidBody2D/CharacterBody2D extend it.
 */
class PhysicsObject2D extends CollisionObject2D
{
    protected float $velocity_x = 0;
    protected float $velocity_y = 0;
    /** Accumulated fractional pixels (carries over so sub-pixel movement becomes visible) */
    protected float $remainder_x = 0;
    protected float $remainder_y = 0;

    public function getVelocity(): array
    {
        return [$this->velocity_x, $this->velocity_y];
    }

    public function setVelocity(float $x, float $y): static
    {
        $this->velocity_x = $x;
        $this->velocity_y = $y;
        return $this;
    }

    public function _physicsProcess(float $delta): void
    {
        [$px, $py] = $this->getPosition();
        $dx = $this->velocity_x * $delta + $this->remainder_x;
        $dy = $this->velocity_y * $delta + $this->remainder_y;
        $move_x = (int) round($dx);
        $move_y = (int) round($dy);
        $this->remainder_x = $dx - $move_x;
        $this->remainder_y = $dy - $move_y;
        $new_x = $px + $move_x;
        $new_y = $py + $move_y;

        $parent = $this->getParent();
        if ($parent instanceof CollisionObject2D) {
            $parent->updateChildPosition($this, $new_x, $new_y);
            [$ax, $ay] = $this->getPosition();
            if ($ax !== $new_x) {
                $this->velocity_x = -$this->velocity_x;
            }
            if ($ay !== $new_y) {
                $this->velocity_y = -$this->velocity_y;
            }
        } else {
            $this->setPosition($new_x, $new_y);
        }

        parent::_physicsProcess($delta);
    }
}
