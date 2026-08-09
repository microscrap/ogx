---
type: Trap
title: Present vs poll ownership
description: "OgxFramebuffer::present() swaps only; OpenGLWindowHandler::pollNative owns glfwPollEvents."
tags: [trap, glfw, present, poll]
generated: { by: "cursor-agent/grok-4.5", at: "2026-08-09T04:40:00Z" }
status: draft
---

# Trap

Do not put `glfwPollEvents` inside both `present()` and `pollEvents()` — windowed Canvas always does `present()->pollEvents()`.

**Ownership:**

- `OgxFramebuffer::present()` → make context current, sync drawable, `swapBuffers`
- `OpenGLWindowHandler::pollNative()` → `Window::pollEvents()` then `OpenGLInputHandler::poll()`
- `OpenGLInputHandler::poll()` → samples glfw `Input` only (never `pollEvents`)

Headless `OgxFramebuffer::sized()->present()` still draws/swaps; call `Window::pollEvents()` yourself only if you need input/close flags.
