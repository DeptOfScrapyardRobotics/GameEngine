<?php

namespace ScrapyardIO\Libraries\GameEngine\Nodes\Node2D;

/**
 * PhysicsObject2D for character movement (move_and_slide style).
 * Godot: CharacterBody2D has move_and_slide(), move_and_collide(), is_on_floor(), etc.
 */
class CharacterBody2D extends PhysicsObject2D
{
    public function moveAndSlide(): void
    {
        // Velocity is applied in _physicsProcess via parent PhysicsObject2D
        // Override for custom movement logic (e.g. jump, gravity)
    }
}
