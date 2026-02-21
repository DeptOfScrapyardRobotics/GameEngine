<?php

namespace ScrapyardIO\Libraries\GameEngine\Nodes;

class Node2D extends CanvasItem
{
    protected int $position_x = 0;
    protected int $position_y = 0;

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

    /** Global position (accumulates parent transforms). */
    public function getGlobalPosition(): array
    {
        [$px, $py] = $this->parent instanceof Node2D
            ? $this->parent->getGlobalPosition()
            : [0, 0];
        return [$px + $this->position_x, $py + $this->position_y];
    }
}
