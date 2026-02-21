<?php

namespace ScrapyardIO\Libraries\GameEngine;

use ScrapyardIO\Libraries\Displays\ScrapyardDisplay;
use ScrapyardIO\Libraries\GFX\Core\Displays\ScrapyardGFXDisplay;

class Game
{
    protected float $target_delta;
    protected SceneTree $scene_tree;
    protected bool $running = false;

    public function __construct(ScrapyardDisplay $display)
    {
        $this->scene_tree = new SceneTree(
            $display->width(),
            $display->height(),
            $display->bitsPerPixel()
        );
        $this->scene_tree->setDisplayOutput($display);
        $this->target_delta = 1.0 / 60;
    }

    public function getTree(): SceneTree
    {
        return $this->scene_tree;
    }

    public function run(): void
    {
        $this->running = true;
        $last = microtime(true);

        while ($this->running)
        {
            $now = microtime(true);
            $delta = min($now - $last, $this->target_delta * 2); // clamp
            $last = $now;

            $this->scene_tree->process($delta);
            $this->scene_tree->draw();
            $this->scene_tree->flushToDisplay();
        }
    }

    public function quit(): void
    {
        $this->running = false;
    }
}
