<?php

namespace ScrapyardIO\Libraries\GameEngine\Nodes;

use ScrapyardIO\Libraries\GameEngine\SceneTree;
use ScrapyardIO\Libraries\GFX\Core\Concerns\ScrapyardGFX;
use ScrapyardIO\Libraries\GFX\Support\FrameBuffers\DirtyFrameBuffer;
use ScrapyardIO\Libraries\GFX\Support\FrameBuffers\FrameBuffer;

abstract class CanvasItem extends Node
{
    use ScrapyardGFX;

    protected int $z_index = 0;
    protected bool $visible = true;

    public function __construct(int $width, int $height, int $bits_per_pixel)
    {
        $this->buffer = new DirtyFrameBuffer($width, $height, $bits_per_pixel);
    }

    public function setZIndex(int $z): static
    {
        $this->z_index = $z;
        return $this;
    }

    public function getZIndex(): int
    {
        return $this->z_index;
    }

    public function setVisible(bool $visible): static
    {
        $this->visible = $visible;
        return $this;
    }

    public function isVisible(): bool
    {
        return $this->visible;
    }

    public function getBuffer(): DirtyFrameBuffer
    {
        assert($this->buffer instanceof DirtyFrameBuffer);
        return $this->buffer;
    }

    /**
     * Override: draw into $this->buffer using ScrapyardGFX (fillRect, print, etc.).
     */
    protected function _draw(): void {}

    /**
     * Override to make a color transparent when blitting to parent (e.g. TextLabel with 0 = transparent).
     */
    protected function getBlitTransparentColor(): ?int
    {
        return null;
    }

    /**
     * Composite this node (plus children) into the parent buffer.
     * Replaces the old draw(Canvas, ox, oy) / _draw_internal approach.
     */
    public function drawInto(FrameBuffer $parent_buffer, int $offset_x, int $offset_y): void
    {
        if (!$this->visible) {
            return;
        }

        if (SceneTree::isDebug() && SceneTree::getFrame() <= 3) {
            $depth = 0;
            $n = $this;
            while ($n->parent) { $depth++; $n = $n->parent; }
            $transparent = $this->getBlitTransparentColor();
            error_log(sprintf("[DRAW] %s %s z=%d pos=(%d,%d) transparent=%s", str_repeat('  ', $depth), (new \ReflectionClass($this))->getShortName(), $this->z_index, $offset_x, $offset_y, $transparent !== null ? (string) $transparent : 'null'));
        }

        $this->_draw();

        $children = $this->children;
        usort($children, fn(Node $a, Node $b) =>
        ($a instanceof CanvasItem && $b instanceof CanvasItem)
            ? $a->z_index <=> $b->z_index
            : 0
        );

        if (SceneTree::isDebug() && SceneTree::getFrame() <= 3 && !empty($children)) {
            $d = 0;
            $n = $this;
            while ($n->parent) { $d++; $n = $n->parent; }
            $order = array_map(fn($c) => (new \ReflectionClass($c))->getShortName() . '(z=' . ($c instanceof CanvasItem ? $c->getZIndex() : '?') . ')', $children);
            error_log(sprintf("[DRAW] %s   -> children draw order: [%s]", str_repeat('  ', $d), implode(', ', $order)));
        }

        $draw_target = ($this->parent === null) ? $parent_buffer : $this->buffer;
        foreach ($children as $child) {
            if ($child instanceof CanvasItem) {
                $child_pos = ($child instanceof Node2D || $child instanceof Control)
                    ? $child->getPosition()
                    : [0, 0];
                $child->drawInto($draw_target, $child_pos[0], $child_pos[1]);
            }
        }

        if ($this->parent === null) {
            return;
        }

        $transparent = $this->getBlitTransparentColor();
        if (SceneTree::isDebug() && SceneTree::getFrame() <= 3) {
            $d = 0;
            $n = $this;
            while ($n->parent) { $d++; $n = $n->parent; }
            error_log(sprintf("[DRAW] %s   -> blit to parent: %s", str_repeat('  ', $d), $transparent !== null ? "FULL buffer transparent=$transparent" : "dirty rects"));
        }
        if ($transparent !== null) {
            $parent_buffer->blit(
                $offset_x,
                $offset_y,
                $this->buffer->canvas(),
                0,
                0,
                $this->width(),
                $this->height(),
                $transparent
            );
        } elseif ($parent_buffer->viewportWidth() === $this->width() && $parent_buffer->viewportHeight() === $this->height() && $offset_x === 0 && $offset_y === 0) {
            $parent_buffer->blit(0, 0, $this->buffer->canvas(), 0, 0, $this->width(), $this->height(), null);
        } else {
            foreach ($this->buffer->getDirtyRectangles() as $rect) {
                $parent_buffer->blit(
                    $offset_x + $rect->min_x,
                    $offset_y + $rect->min_y,
                    $this->buffer->canvas(),
                    $rect->min_x,
                    $rect->min_y,
                    $rect->width(),
                    $rect->height(),
                    null
                );
            }
        }
        $this->buffer->clearDirty();
    }
}
