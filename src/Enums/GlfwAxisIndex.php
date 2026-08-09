<?php

namespace Microscrap\GFX\OGX\Enums;

/**
 * GLFW gamepad axis indices (glfw3.h) — local unique backed enum.
 *
 * microscrap/glfw {@see \Microscrap\Bindings\GLFW\Enums\GamepadAxis} includes a LAST
 * alias that makes named {@code Enum::CASE->value} access fatal on PHP 8.4.
 */
enum GlfwAxisIndex: int
{
    case LEFT_X = 0;
    case LEFT_Y = 1;
    case RIGHT_X = 2;
    case RIGHT_Y = 3;
    case LEFT_TRIGGER = 4;
    case RIGHT_TRIGGER = 5;
}
