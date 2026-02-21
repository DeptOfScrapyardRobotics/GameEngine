<?php

namespace ScrapyardIO\Libraries\GameEngine\Nodes\Node2D;

use ScrapyardIO\Libraries\GameEngine\Nodes\CanvasItem;
use ScrapyardIO\Libraries\GameEngine\SceneTree;

/**
 * CollisionObject2D with exclusion zone and shape-shape collision resolution.
 * Children move first, then exclusion zone and inter-shape collisions are resolved.
 */
class PhysicsBounds2D extends CollisionObject2D
{
    /** @var array{0:int,1:int,2:int,3:int}|null ex, ey, width, height - shapes cannot enter */
    protected ?array $exclusion_zone = null;

    public function setExclusionZone(int $x, int $y, int $w, int $h): static
    {
        $this->exclusion_zone = [$x, $y, $w, $h];
        return $this;
    }

    public function _physicsProcessInternal(float $delta): void
    {
        if (SceneTree::isDebug() && SceneTree::getFrame() <= 3) {
            $depth = 0;
            $n = $this;
            while ($n->parent) { $depth++; $n = $n->parent; }
            error_log(sprintf("[PHYSICS] %s PhysicsBounds2D z=%d (custom: children first, then resolve)", str_repeat('  ', $depth), $this->getZIndex()));
        }
        foreach ($this->children as $child) {
            $child->_physicsProcessInternal($delta);
        }
        $this->resolveExclusionZone();
        $this->resolveShapeCollisions();
        $this->clampChildrenToBounds();
    }

    protected function clampChildrenToBounds(): void
    {
        foreach ($this->children as $child) {
            if (!$child instanceof PhysicsObject2D || !$child instanceof CanvasItem) {
                continue;
            }
            $this->updateChildPosition($child, ...$child->getPosition());
        }
    }

    protected function resolveExclusionZone(): void
    {
        if ($this->exclusion_zone === null) {
            return;
        }
        [$ex, $ey, $ew, $eh] = $this->exclusion_zone;

        foreach ($this->children as $child) {
            if (!$child instanceof PhysicsObject2D || !$child instanceof CanvasItem) {
                continue;
            }
            [$x, $y] = $child->getPosition();
            $w = $child->buffer()->viewportWidth();
            $h = $child->buffer()->viewportHeight();

            if ($x + $w <= $ex || $x >= $ex + $ew || $y + $h <= $ey || $y >= $ey + $eh) {
                continue;
            }

            $pen_left = ($x + $w) - $ex;
            $pen_right = ($ex + $ew) - $x;
            $pen_top = ($y + $h) - $ey;
            $pen_bottom = ($ey + $eh) - $y;

            $min_pen = min($pen_left, $pen_right, $pen_top, $pen_bottom);
            [$vx, $vy] = $child->getVelocity();

            if ($min_pen === $pen_left) {
                $child->setPosition($ex - $w, $y);
                $child->setVelocity(-$vx, $vy);
            } elseif ($min_pen === $pen_right) {
                $child->setPosition($ex + $ew, $y);
                $child->setVelocity(-$vx, $vy);
            } elseif ($min_pen === $pen_top) {
                $child->setPosition($x, $ey - $h);
                $child->setVelocity($vx, -$vy);
            } else {
                $child->setPosition($x, $ey + $eh);
                $child->setVelocity($vx, -$vy);
            }
        }
    }

    protected function resolveShapeCollisions(): void
    {
        $shapes = [];
        foreach ($this->children as $child) {
            if ($child instanceof PhysicsObject2D && $child instanceof CanvasItem) {
                $shapes[] = $child;
            }
        }

        $n = count($shapes);
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $a = $shapes[$i];
                $b = $shapes[$j];
                [$ax, $ay] = $a->getPosition();
                $aw = $a->buffer()->viewportWidth();
                $ah = $a->buffer()->viewportHeight();
                [$bx, $by] = $b->getPosition();
                $bw = $b->buffer()->viewportWidth();
                $bh = $b->buffer()->viewportHeight();

                if ($ax + $aw <= $bx || $bx + $bw <= $ax || $ay + $ah <= $by || $by + $bh <= $ay) {
                    continue;
                }

                $overlap_x = min($ax + $aw, $bx + $bw) - max($ax, $bx);
                $overlap_y = min($ay + $ah, $by + $bh) - max($ay, $by);

                if ($overlap_x <= 0 || $overlap_y <= 0) {
                    continue;
                }

                if ($overlap_x < $overlap_y) {
                    $half = (int) ($overlap_x / 2);
                    if ($ax < $bx) {
                        $a->setPosition($ax - $half, $ay);
                        $b->setPosition($bx + $half, $by);
                    } else {
                        $a->setPosition($ax + $half, $ay);
                        $b->setPosition($bx - $half, $by);
                    }
                    [$avx, $avy] = $a->getVelocity();
                    [$bvx, $bvy] = $b->getVelocity();
                    $a->setVelocity($bvx, $avy);
                    $b->setVelocity($avx, $bvy);
                } else {
                    $half = (int) ($overlap_y / 2);
                    if ($ay < $by) {
                        $a->setPosition($ax, $ay - $half);
                        $b->setPosition($bx, $by + $half);
                    } else {
                        $a->setPosition($ax, $ay + $half);
                        $b->setPosition($bx, $by - $half);
                    }
                    [$avx, $avy] = $a->getVelocity();
                    [$bvx, $bvy] = $b->getVelocity();
                    $a->setVelocity($avx, $bvy);
                    $b->setVelocity($bvx, $avy);
                }
            }
        }
    }
}
