<?php

namespace ScrapyardIO\Libraries\GameEngine;

use ScrapyardIO\Libraries\GameEngine\Nodes\Node;
use ScrapyardIO\Libraries\Displays\ScrapyardDisplay;
use ScrapyardIO\Libraries\GameEngine\Nodes\CanvasItem;
use ScrapyardIO\Libraries\GFX\Support\Enums\BlockDirection;
use ScrapyardIO\Libraries\GFX\Support\Enums\RenderDirection;
use ScrapyardIO\Libraries\GFX\Support\FrameBuffers\DirtyFrameBuffer;

class SceneTree
{
    protected static bool $debug = false;
    protected static int $frame = 0;

    protected ?Node $root = null;
    protected DirtyFrameBuffer $buffer;
    protected ?ScrapyardDisplay $display = null;
    protected BlockDirection $block_direction = BlockDirection::HORIZONTAL;
    protected RenderDirection $render_direction = RenderDirection::HORIZONTAL;

    public function __construct(int $width, int $height, int $bpp)
    {
        $this->buffer = new DirtyFrameBuffer($width, $height, $bpp);
    }

    public function getRoot(): ?Node { return $this->root; }
    public function getBuffer(): DirtyFrameBuffer { return $this->buffer; }

    public function setRoot(Node $node): static
    {
        if ($this->root !== null) {
            $this->root->_exitTree();
        }

        $this->root = $node;
        $node->_enterTree($this);
        return $this;
    }

    public function setDisplayOutput(ScrapyardDisplay $output): static
    {
        $this->display = $output;
        return $this->setRenderMode($this->display->blockDirection(), $this->display->renderDirection());
    }

    public function setRenderMode(BlockDirection $block, RenderDirection $direction): static
    {
        $this->block_direction = $block;
        $this->render_direction = $direction;
        return $this;
    }

    public static function setDebug(bool $on): void
    {
        self::$debug = $on;
    }

    public static function isDebug(): bool
    {
        return self::$debug;
    }

    public static function getFrame(): int
    {
        return self::$frame;
    }

    public function process(float $delta): void
    {
        if (self::$debug) {
            self::$frame++;
            if (self::$frame <= 3) {
                error_log(sprintf("[FRAME %d] process(delta=%.4f)", self::$frame, $delta));
            }
        }
        if ($this->root !== null) {
            $this->root->_physicsProcessInternal($delta);
            $this->root->_processInternal($delta);
        }
    }

    public function draw(): void
    {
        if (self::$debug && self::$frame <= 3) {
            error_log(sprintf("[FRAME %d] draw() - root=%s", self::$frame, $this->root ? get_class($this->root) : 'null'));
        }
        if ($this->root instanceof CanvasItem) {
            $this->root->drawInto($this->buffer, 0, 0);
        }
    }

    public function flushToDisplay(): void
    {
        if (is_null($this->display)) return;

        $block = $this->block_direction;
        $direction = $this->render_direction;
        if ($this->display->bitsPerPixel() === 1) {
            $block = BlockDirection::VERTICAL;
            $direction = RenderDirection::HORIZONTAL;
        }

        $results = $this->buffer->renderDirty($block, $direction);

        foreach ($results as ['rect' => $rect, 'bytes' => $bytes])
        {
            $this->display->setAddressWindow(
                $rect->min_x, $rect->max_x,
                $rect->min_y, $rect->max_y
            );
            $this->display->data($bytes);
        }

        $this->buffer->clearDirty();
    }
}
