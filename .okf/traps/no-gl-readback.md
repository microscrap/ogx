---
type: Trap
title: No GL readback yet
description: "dump/getPixel use a CPU shadow dual-write until ext-opengl exposes glReadPixels."
tags: [trap, opengl, dump]
generated: { by: "cursor-agent/grok-4.5", at: "2026-08-09T03:20:00Z" }
status: draft
---

# Trap

Do not assume `dump()` samples the GPU backbuffer. Headless `setPixel` / `fillRectRaw` / `fill` dual-write a CPU shadow for dump/getPixel. **Windowed** draws skip that shadow (GPU scissor+clear is the on-screen path) — dump/getPixel on a windowed buffer are stale until GL readback exists.

# Related

- [OgxFramebuffer](../core/opengl-framebuffer.md)
- [OpenGLRenderer2D](../core/opengl-renderer2d.md)
- [OpenGL VSync](../core/vsync.md)
