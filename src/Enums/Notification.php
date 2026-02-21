<?php

namespace ScrapyardIO\Libraries\GameEngine\Enums;

enum Notification: int
{
    case ENTER_TREE = 1;
    case EXIT_TREE  = 2;
    case READY     = 3;
    case PROCESS   = 4;
    case PHYSICS_PROCESS = 5;
    case UNHANDLED_INPUT = 6;
    // Add more as needed
}
