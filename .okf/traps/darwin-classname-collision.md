---
type: Trap
title: Concrete vs OpenGLFramebuffer casing
description: "Do not name the concrete OpenGlFramebuffer — Darwin treats it as OpenGLFramebuffer."
tags: [trap, darwin, naming]
generated: { by: "cursor-agent/grok-4.5", at: "2026-08-09T03:30:00Z" }
status: draft
---

# Trap

On case-insensitive filesystems (default macOS), PHP cannot declare `class OpenGlFramebuffer implements OpenGLFramebuffer` — the names collide.

**Fix:** concrete class is `OgxFramebuffer`; tubes contract stays `OpenGLFramebuffer`.
