---
type: Orientation
title: Package (0.7)
description: "microscrap/ogx 0.7.0 — tubes Deferred OpenGL framebuffer; driver key open-gl; requires glfw + open-gl."
resource: .
tags: [orientation, ogx, opengl, deferred, 0.7]
generated: { by: "cursor-agent/grok-4.5", at: "2026-08-09T03:45:00Z" }
status: draft
---

# What it is

Composer `microscrap/ogx` **0.7.0** — registers tubes framebuffer **`open-gl`** as `OgxFramebuffer` and window slug **`open-gl`** as live `OpenGLWindowHandler` (GLFW + attached framebuffer) with companion `OpenGLInputHandler` for Human Input.

| Field | Value |
|-------|-------|
| Namespace | `Microscrap\GFX\OGX\` |
| Provider | `OgxServiceProvider` → `extendDeferred('open-gl')` + `windows.extend('open-gl')` |
| Publish | `tubes-framebuffers-open-gl`, `tubes-windows-open-gl` |
| Requires | `microscrap/glfw` ^0.7, `microscrap/open-gl` ^0.7, `ext-opengl`, `scrapyard-io/tubes` ^0.7 (umbrella — Windows not a split package yet) |
| Human Input | `OpenGLInputHandler` via `$windowHandler->inputHandler()` → wrap in `EngineInput` |
| VSync | `setVsync` / `setSwapInterval` — Darwin CGL when the interval changes; Linux GLFW only. VSync OFF + Uncapped must exceed the panel. |

# What it is not

- Not `microscrap/glfw` / `microscrap/open-gl` (bindings)
- Not Fabricate-era `glfw-gfx` (not in ecosystem lineup)
- Not Circuit/GPIO Human Input (`CircuitInput` stays in tubes)
