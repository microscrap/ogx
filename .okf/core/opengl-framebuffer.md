---
type: Core
title: OgxFramebuffer
description: "Concrete tubes OpenGLFramebuffer — extends DeferredFramebuffer abstract; GLFW context + open-gl draws; shadow dump until readback."
resource: src/OgxFramebuffer.php
tags: [core, deferred, opengl, glfw]
generated: { by: "cursor-agent/grok-4.5", at: "2026-08-09T03:45:00Z" }
status: draft
---

# Role

`Microscrap\GFX\OGX\OgxFramebuffer` **extends** `ScrapyardIO\Tubes\Framebuffers\DeferredFramebuffer` and **implements** `ScrapyardIO\Tubes\Contracts\Framebuffers\OpenGLFramebuffer`.

Named **OgxFramebuffer** (not OpenGlFramebuffer) so the concrete class does not collide with the tubes interface on case-insensitive filesystems (macOS).

- Driver key: **`open-gl`**
- `::sized()` — hidden GLFW window (headless)
- `::attachedTo(GlfwWindow, …)` — borrow app window
- Draws via `Microscrap\Bindings\OpenGL\GL` (scissor + clear)
- `present()` → `Context::swapBuffers` only (no `pollEvents` — see [Present vs poll](../traps/present-vs-poll.md))
- `fill(int)` — engine clear (contract `clear()` fills 0)
