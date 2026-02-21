<?php

namespace ScrapyardIO\Libraries\GameEngine\Nodes\Control;

use ScrapyardIO\Libraries\GameEngine\Nodes\Control as BaseControl;
use ScrapyardIO\Libraries\GFX\Fonts\GFXFont;
use ScrapyardIO\Libraries\GFX\Support\Enums\PredefinedColor;

/**
 * Control that displays text. Centers text by default, truncates with ellipsis if overflow.
 * Godot: Label with align, valign, autowrap, etc.
 *
 * Use setFont() or pass a GFXFont to the constructor to use custom fonts (e.g. Montserrat, Spleen, Unscii).
 * When null, uses the built-in ClassicFont.
 */
class TextLabel extends BaseControl
{
    protected string $text = '';
    protected ?int $text_bg_color = null;
    protected ?int $background_color = null;
    protected bool $transparent_background = false;
    protected int $text_size = 1;

    public function __construct(
        int $width,
        int $height,
        int $bits_per_pixel,
        string $text = '',
        ?int $text_color = null,
        ?int $text_bg_color = null,
        ?int $background_color = null,
        int $text_size = 1,
        ?GFXFont $font = null,
        bool $transparent_background = false
    ) {
        parent::__construct($width, $height, $bits_per_pixel);
        $this->text = $text;
        $this->text_size = $text_size;
        $this->text_color = $text_color ?? PredefinedColor::WHITE->toInt($bits_per_pixel);
        $this->text_bg_color = $text_bg_color ?? 0;
        $this->background_color = $background_color ?? PredefinedColor::BLACK->toInt($bits_per_pixel);
        $this->transparent_background = $transparent_background;
        if ($font !== null) {
            $this->setFont($font);
        }
    }

    /**
     * Set a custom GFX font (e.g. Montserrat14, Spleen5x8). Pass null to use the built-in ClassicFont.
     */
    public function setFont(?GFXFont $f = null): static
    {
        parent::setFont($f);
        $this->getBuffer()->markDirty(0, $this->width() - 1, 0, $this->height() - 1);
        return $this;
    }

    public function setText(string $text): static
    {
        $this->text = $text;
        $this->getBuffer()->markDirty(0, $this->width() - 1, 0, $this->height() - 1);
        return $this;
    }

    public function getText(): string
    {
        return $this->text;
    }

    protected function getBlitTransparentColor(): ?int
    {
        return $this->transparent_background ? 0 : null;
    }

    protected function _draw(): void
    {
        if (!$this->transparent_background && $this->background_color !== null) {
            $this->fillRect(0, 0, $this->width(), $this->height(), $this->background_color);
        }
        $this->setTextSize($this->text_size, $this->text_size);
        $this->setTextColor($this->text_color, $this->text_bg_color);

        $available_width = $this->width();
        $available_height = $this->height();

        if ($this->text === '') {
            return;
        }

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

        $text_x = (int) (($this->width() - $text_width) / 2) - $bounds['x1'];
        $text_y = (int) (($this->height() - $text_height) / 2) - $bounds['y1'];

        $this->setCursor($text_x, $text_y)->print($display_text);
    }
}
