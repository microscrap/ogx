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
- `present()` → make current, `Context::swapBuffers` only (no `pollEvents` — see [Present vs poll](../traps/present-vs-poll.md))
- `setSwapInterval(0|1)` — honored by `bindContext()` so vsync is a toggle, not a hardcoded `1`. On Darwin, CGL `SWAP_INTERVAL` is applied when the interval changes; see [macOS swap interval](../traps/darwin-swap-interval.md). Linux uses GLFW `swapInterval`.
- Windowed `fill` / `fillRectRaw` / `setPixel` skip the CPU shadow (present is GPU scissor+clear). Headless still dual-writes for dump/getPixel.
- `fill(int)` — engine clear (contract `clear()` fills 0)

## PanelIC / FormatSpec flush (headless)

CPU shadow is authoritative (no GL readback yet). Host words are `0xRRGGBBAA`:

- Dirty rects on draw; `deferDirty()` unions circle/text runs into one bbox
- Whole-surface dirty → `RenderType::FULL`
- Sparse dirty → `RenderType::PARTIAL` (shadow slice + pack)
- ROW_MAJOR B32 / B16 → chunked `pack()` (RGBA→RGB565); other specs via `PixelStore`
- `damageGranularity()` is **pixel** when headless so PanelIC `supportsPartialRefresh()` engages

# Related

- [OpenGLWindowHandler](opengl-window-handler.md)
- [OpenGL VSync](vsync.md)
- [No GL readback yet](../traps/no-gl-readback.md)
- [macOS glfwSwapInterval(0) is ignored](../traps/darwin-swap-interval.md)
