---
type: Trap
title: "macOS glfwSwapInterval(0) is ignored"
description: "NSOpenGL keeps vsync on unless CGL kCGLCPSwapInterval is set while the context is current."
tags: [trap, opengl, vsync, darwin, glfw]
generated: { by: "cursor-agent/grok-4.6", at: "2026-08-12T18:55:00Z" }
status: draft
---

# Trap

`glfwSwapInterval(0)` does **not** unlock present on macOS. The window stays at the **panel refresh** even when Tetriminos Target FPS is 120 / 180 / 240 / Uncapped. Sleep in the app can only **cap**; CGL swap interval 0 is what removes the **floor**.

# Guidance

- `DarwinCglSwapInterval::apply(0|1)` → `CGLSetParameter(CGLGetCurrentContext(), SWAP_INTERVAL, …)` (`CglContextParameter::SWAP_INTERVAL` = 222)
- Call it from `setVsync` / `setSwapInterval` **only when the interval changes**. `CGLSetParameter` on every present is a GPU sync and drops a 60Hz loop to ~45fps.
- Context must be current (`glfwMakeContextCurrent`) first
- Linux: the helper is a no-op (`PHP_OS_FAMILY !== Darwin`); GLFW `swapInterval(0)` unlocks there
- `FramePacer` still owns the numbered cap after present unlocks. VSync OFF + Uncapped must be able to exceed the panel refresh.

# Related

- [OpenGL VSync](../core/vsync.md)
- [OpenGLWindowHandler](../core/opengl-window-handler.md)
- [OgxFramebuffer](../core/opengl-framebuffer.md)
