<?php

namespace ScrapyardIO\Libraries\GameEngine\Nodes\Control;

use ScrapyardIO\Libraries\GameEngine\Enums\Notification;
use ScrapyardIO\Libraries\GameEngine\Nodes\Control as BaseControl;
use ScrapyardIO\Libraries\GameEngine\Nodes\Node;
use ScrapyardIO\Libraries\GFX\Support\Enums\PredefinedColor;

/**
 * Control that arranges children horizontally (side by side, left to right).
 * Godot: HBoxContainer with separation, alignment.
 */
class HorizontalBox extends BaseControl
{
    protected int $separation = 0;
    protected ?int $bg_color = null;

    public function __construct(
        int $width,
        int $height,
        int $bits_per_pixel,
        int $separation = 0,
        ?int $background_color = null
    ) {
        parent::__construct($width, $height, $bits_per_pixel);
        $this->separation = $separation;
        $this->bg_color = $background_color ?? PredefinedColor::BLACK->toInt($bits_per_pixel);
    }

    protected function _draw(): void
    {
        if ($this->bg_color !== null) {
            $this->fillRect(0, 0, $this->width(), $this->height(), $this->bg_color);
        }
    }

    public function _notification(Notification $what): void
    {
        if ($what === Notification::READY) {
            $this->layoutChildren();
        }
    }

    public function addChild(Node $child): static
    {
        $result = parent::addChild($child);
        if ($this->ready && $child instanceof BaseControl) {
            $this->layoutChildren();
        }
        return $result;
    }

    protected function layoutChildren(): void
    {
        $children = array_filter($this->children, fn(Node $c) => $c instanceof BaseControl);
        $count = count($children);
        if ($count === 0) {
            return;
        }

        $total_sep = $this->separation * ($count - 1);
        $slot_width = (int) (($this->width() - $total_sep) / $count);
        $x = 0;

        foreach ($children as $child) {
            /** @var BaseControl $child */
            $child->setPosition($x, 0);
            $x += $slot_width + $this->separation;
        }
    }
}
