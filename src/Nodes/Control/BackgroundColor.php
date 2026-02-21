<?php

namespace ScrapyardIO\Libraries\GameEngine\Nodes\Control;

use ScrapyardIO\Libraries\GameEngine\Nodes\Control as BaseControl;

/**
 * Control that fills its area with a solid color. Good for panels, backgrounds.
 * Godot: ColorRect, or StyleBoxFlat on Panel.
 */
class BackgroundColor extends BaseControl
{
    public function __construct(
        int $width,
        int $height,
        int $bits_per_pixel,
        protected int $color
    ) {
        parent::__construct($width, $height, $bits_per_pixel);
    }

    public function setColor(int $color): static
    {
        $this->color = $color;
        $this->getBuffer()->markDirty(0, $this->width() - 1, 0, $this->height() - 1);
        return $this;
    }

    protected function _draw(): void
    {
        $this->fillRect(0, 0, $this->width(), $this->height(), $this->color);
    }
}
