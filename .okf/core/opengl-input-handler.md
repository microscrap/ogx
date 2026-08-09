---
type: Core
title: OpenGLInputHandler
description: "tubes InputHandler for open-gl — samples microscrap/glfw Input after Window::pollEvents; owned by OpenGLWindowHandler."
resource: src/OpenGLInputHandler.php
tags: [core, input, handler, opengl, glfw, human-input]
generated: { by: "cursor-agent/grok-4.5", at: "2026-08-09T07:00:00Z" }
status: draft
---

# Role

`Microscrap\GFX\OGX\OpenGLInputHandler` extends tubes `Inputs\InputHandler` for the **open-gl** companion.

| Concern | Behavior |
|---------|----------|
| Attach | `attach(GlfwWindow)` from `OpenGLWindowHandler` after native boot; installs scroll callback |
| `poll()` | Reads `Input::getKey` / `getMouseButton` / `getCursorPos` + joystick/gamepad state — **does not** `pollEvents` |
| Fan-out | `OpenGLWindowHandler::pollNative()` → `Window::pollEvents()` then `inputHandler()->poll()` |
| Host API | Wrap with tubes `EngineInput` via `$window->inputHandler()` |
| Detach | On window destroy — clears devices + scroll callback |

# Device mapping

| GLFW | Tubes medium |
|------|----------------|
| Keys (`Key` enum, unique values) | `Keyboard` string keys (`a`, `escape`, `left_shift`, …) |
| Mouse buttons 1–5 + cursor + scroll | `Mouse` + `DigitalButton` (`left`…`x2`) |
| `joystickIsGamepad` + `getGamepadState` | `GameController` (sticks + digital buttons + trigger analog buttons) |
| Other present joysticks | `GamePad` (digital buttons only — no sticks) |

Triggers normalize GLFW −1..1 (rest −1) → AnalogButton 0..1.

Axis indices use package-local `Enums\GlfwAxisIndex` (unique backed cases). See [GLFW enum aliases trap](../traps/glfw-enum-aliases.md).

# Related

- tubes `.okf/core/input-handler.md` (engine matrix)
- [OpenGLWindowHandler](opengl-window-handler.md)
- [Present vs poll](../traps/present-vs-poll.md)
- [GLFW enum aliases](../traps/glfw-enum-aliases.md)
