<?php

namespace ScrapyardIO\Libraries\GameEngine\Nodes;

/**
 * Base for UI controls. Provides layout position (for parent containers) and min size.
 * Godot: Control has rect_position, rect_size, anchors, etc.
 */
abstract class Control extends CanvasItem
{
    protected int $position_x = 0;
    protected int $position_y = 0;
    protected int $min_width = 0;
    protected int $min_height = 0;
    protected ?int $size_x = null;
    protected ?int $size_y = null;

    public function setPosition(int $x, int $y): static
    {
        $this->position_x = $x;
        $this->position_y = $y;
        return $this;
    }

    public function getPosition(): array
    {
        return [$this->position_x, $this->position_y];
    }

    public function setMinSize(int $w, int $h): static
    {
        $this->min_width = $w;
        $this->min_height = $h;
        return $this;
    }

    public function setCustomMinimumSize(int $w, int $h): static
    {
        return $this->setMinSize($w, $h);
    }
}
