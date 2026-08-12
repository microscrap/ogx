---
type: Core
title: OpenGLWindowHandler
description: "tubes WindowHandler for slug open-gl — GLFW visible window + OgxFramebuffer::attachedTo; present swaps, poll owns events."
resource: src/OpenGLWindowHandler.php
tags: [core, window, handler, opengl, glfw]
generated: { by: "cursor-agent/grok-4.5", at: "2026-08-09T04:40:00Z" }
status: draft
---

# Role

`Microscrap\GFX\OGX\OpenGLWindowHandler` extends tubes `WindowHandler` for registry slug **`open-gl`**.

| Hook | Behavior |
|------|----------|
| `defineFormatSpec()` | `OgxFramebuffer::rgbaSpec()` (ROW_MAJOR B32 MSB) |
| `bootNative()` | `glfwInit` once → visible GLFW window + GL 2.1 context current |
| `bindFramebuffer()` | `OgxFramebuffer::attachedTo($glfwWindow, …)` — **not** headless |
| `presentNative()` | Bound `OgxFramebuffer::present()` (swapBuffers only) |
| `pollNative()` | `Window::pollEvents()` then `inputHandler()->poll()` — **owns** the event pump + HumanInput fan-out |
| `shouldClose()` | `Window::windowShouldClose` |
| `destroyNative()` | detach input handler; destroy owned GLFW window; does **not** `glfwTerminate` |
| `inputHandler()` | lazy `OpenGLInputHandler`; attached on boot |
| `setVsync(bool)` | GLFW `swapInterval` 1/0 + `OgxFramebuffer::setSwapInterval` + Darwin `CGLSetParameter` when the interval changes (glfw 0 is ignored on macOS; Linux uses GLFW only) |

# Present vs poll

`OgxFramebuffer::present()` swaps only. Canvas loops call `$window->present()->pollEvents()` without double-polling. Headless `::sized()` callers that need events must poll explicitly.

Human Input: wrap `$handler->inputHandler()` in tubes `EngineInput`. `OpenGLInputHandler::poll()` never calls `pollEvents`.

# Related

- tubes `.okf/core/window-handler.md`
- [OgxFramebuffer](opengl-framebuffer.md)
- [OpenGLInputHandler](opengl-input-handler.md)
- [Poll ownership](../traps/present-vs-poll.md)
- [macOS glfwSwapInterval(0) is ignored](../traps/darwin-swap-interval.md)
- [OpenGL VSync](vsync.md)
