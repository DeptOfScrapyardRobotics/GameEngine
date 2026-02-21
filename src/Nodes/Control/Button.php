<?php

namespace ScrapyardIO\Libraries\GameEngine\Nodes\Control;

use ScrapyardIO\Libraries\GameEngine\Nodes\Control as BaseControl;
use ScrapyardIO\Libraries\GFX\Support\Enums\PredefinedColor;

/**
 * Control that displays a clickable/pressable button with text.
 * Godot: Button with custom theme (normal, hover, pressed, disabled).
 */
class Button extends BaseControl
{
    protected string $text = '';
    protected int $text_size = 1;
    protected int $text_color;
    protected int $text_bg_color;
    protected int $button_bg_color;
    protected ?int $border_color = null;
    protected int $border_thickness = 1;
    protected int $border_radius = 0;
    protected int $pressed_text_color;
    protected int $pressed_text_bg_color;
    protected int $pressed_button_bg_color;
    protected bool $pressed = false;
    protected bool $pressed_state_dirty = false;

    public function __construct(
        int $width,
        int $height,
        int $bits_per_pixel,
        string $text = '',
        int $text_size = 1,
        ?int $text_color = null,
        ?int $text_bg_color = null,
        ?int $button_bg_color = null,
        ?int $border_color = null,
        int $border_thickness = 1,
        int $border_radius = 0,
        ?int $pressed_text_color = null,
        ?int $pressed_text_bg_color = null,
        ?int $pressed_button_bg_color = null
    ) {
        parent::__construct($width, $height, $bits_per_pixel);
        $this->text = $text;
        $this->text_size = $text_size;
        $this->text_color = $text_color ?? PredefinedColor::WHITE->toInt($bits_per_pixel);
        $this->text_bg_color = $text_bg_color ?? PredefinedColor::BLACK->toInt($bits_per_pixel);
        $this->button_bg_color = $button_bg_color ?? PredefinedColor::BLACK->toInt($bits_per_pixel);
        $this->border_color = $border_color ?? PredefinedColor::WHITE->toInt($bits_per_pixel);
        $this->border_thickness = $border_thickness;
        $this->border_radius = $border_radius;
        $this->pressed_text_color = $pressed_text_color ?? PredefinedColor::BLACK->toInt($bits_per_pixel);
        $this->pressed_text_bg_color = $pressed_text_bg_color ?? PredefinedColor::WHITE->toInt($bits_per_pixel);
        $this->pressed_button_bg_color = $pressed_button_bg_color ?? PredefinedColor::WHITE->toInt($bits_per_pixel);
    }

    public function setPressed(bool $pressed): static
    {
        if ($this->pressed !== $pressed) {
            $this->pressed = $pressed;
            $this->pressed_state_dirty = true;
        }
        return $this;
    }

    public function isPressed(): bool
    {
        return $this->pressed;
    }

    public function _process(float $delta): void
    {
        if ($this->pressed_state_dirty) {
            $this->getBuffer()->markDirty(0, $this->width() - 1, 0, $this->height() - 1);
            $this->pressed_state_dirty = false;
        }
    }

    protected function _draw(): void
    {
        $txt_color = $this->pressed ? $this->pressed_text_color : $this->text_color;
        $txt_bg = $this->pressed ? $this->pressed_text_bg_color : $this->text_bg_color;
        $btn_bg = $this->pressed ? $this->pressed_button_bg_color : $this->button_bg_color;

        if ($this->border_radius > 0) {
            $this->fillRoundRect(0, 0, $this->width(), $this->height(), $this->border_radius, $this->border_color);
            if ($this->border_thickness > 0) {
                $inner_w = $this->width() - ($this->border_thickness * 2);
                $inner_h = $this->height() - ($this->border_thickness * 2);
                $inner_r = max(0, $this->border_radius - $this->border_thickness);
                if ($inner_w > 0 && $inner_h > 0) {
                    $this->fillRoundRect($this->border_thickness, $this->border_thickness, $inner_w, $inner_h, $inner_r, $btn_bg);
                }
            }
        } else {
            $this->fillRect(0, 0, $this->width(), $this->height(), $this->border_color);
            if ($this->border_thickness > 0) {
                $inner_w = $this->width() - ($this->border_thickness * 2);
                $inner_h = $this->height() - ($this->border_thickness * 2);
                if ($inner_w > 0 && $inner_h > 0) {
                    $this->fillRect($this->border_thickness, $this->border_thickness, $inner_w, $inner_h, $btn_bg);
                }
            }
        }

        $this->setTextSize($this->text_size, $this->text_size);
        $padding_x = $this->border_thickness + 2;
        $padding_y = $this->border_thickness + 1;
        $available_width = $this->width() - ($padding_x * 2);
        $available_height = $this->height() - ($padding_y * 2);

        $bounds = $this->getTextBounds($this->text, 0, 0);
        $text_width = $bounds['w'];
        $text_height = $bounds['h'];
        $display_text = $this->text;

        if ($text_width > $available_width) {
            $ellipsis = '...';
            $ellipsis_bounds = $this->getTextBounds($ellipsis, 0, 0);
            $max_text_width = $available_width - $ellipsis_bounds['w'];
            for ($len = strlen($this->text) - 1; $len > 0; $len--) {
                $truncated = substr($this->text, 0, $len);
                $bounds = $this->getTextBounds($truncated, 0, 0);
                if ($bounds['w'] <= $max_text_width) {
                    $display_text = $truncated . $ellipsis;
                    $bounds = $this->getTextBounds($display_text, 0, 0);
                    $text_width = $bounds['w'];
                    $text_height = $bounds['h'];
                    break;
                }
            }
        }

        $text_x = (int) (($this->width() - $text_width) / 2);
        $text_y = (int) (($this->height() - $text_height) / 2);

        $this->setTextColor($txt_color, $txt_bg)->setCursor($text_x, $text_y)->print($display_text);
    }
}
