---
type: Core
title: OpenGL VSync
description: "setVsync / setSwapInterval — GLFW swap interval plus Darwin CGL when the value changes; Linux GLFW only."
resource: src/OpenGLWindowHandler.php
tags: [core, vsync, opengl, glfw, darwin]
generated: { by: "cursor-agent/grok-4.6", at: "2026-08-12T19:35:00Z" }
status: draft
---

# Role

`OpenGLWindowHandler::setVsync(bool)` and `OgxFramebuffer::setSwapInterval(0|1)` are the present-lock toggle. Hardware vsync is a **floor at the panel refresh**. Sleep in the app (`FramePacer`) can only **cap**.

| Platform | Unlock (VSync off) | Lock (VSync on) |
|----------|--------------------|-----------------|
| macOS | GLFW `swapInterval(0)` is ignored; `DarwinCglSwapInterval` sets CGL `kCGLCPSwapInterval` **when the interval changes** | CGL interval 1 |
| Linux | GLFW `swapInterval(0)` | GLFW `swapInterval(1)` |

Do **not** call `CGLSetParameter` every present — that is a GPU sync and drops a 60 Hz loop to ~45 fps. See [macOS swap interval](../traps/darwin-swap-interval.md).

VSync OFF + Uncapped must be allowed to exceed the panel refresh (verified 2026-08-12 on a 120 Hz Mac: present ~0.3 ms, menu 133–150 Hz). Play-scene drops toward ~60 Hz are CPU `fillRect` scissor+clear cost, not a display lock. Windowed draws skip the CPU shadow — [OgxFramebuffer](opengl-framebuffer.md).

# Related

- [OpenGLWindowHandler](opengl-window-handler.md)
- [OgxFramebuffer](opengl-framebuffer.md)
- [macOS glfwSwapInterval(0) is ignored](../traps/darwin-swap-interval.md)
- [Present vs poll ownership](../traps/present-vs-poll.md)
