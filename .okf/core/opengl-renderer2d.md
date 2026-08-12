---
type: Core
title: OpenGLRenderer2D
description: "tubes Renderer2D — DrawingAPI writes into borrowed OgxFramebuffer (setPixel/setSegment/fill)."
resource: src/OpenGLRenderer2D.php
tags: [core, rendering, drawing, opengl]
generated: { by: "cursor-agent/grok-4.5", at: "2026-08-09T05:20:00Z" }
status: draft
---

# Role

`Microscrap\GFX\OGX\OpenGLRenderer2D` extends tubes `Renderer2D` and implements every `DrawingAPI` method against the **borrowed** framebuffer:

```php
$fb = /* OgxFramebuffer from Canvas / WindowHandler / sized() */;
$gfx = (new OpenGLRenderer2D)->setFramebuffer($fb);
$gfx->fill(0xFF203040)->drawPixel(10, 10, 0xFFFFFFFF)->drawLine(0, 0, 20, 20, 0xFFFF0000);
```

Primitives: pixels, segments, lines (Bresenham), rects / round-rects, circles / ellipses, triangles. No rotation / clip stack (phpdafruit concern subset).

**Text:** `use DrawsText` — ClassicFont 5×7 via `print` / `setCursor` / `setTextColor`; custom fonts via `setFont(GFXFont|string)`.

# Constraints

- Bind with `setFramebuffer(Framebuffer &$fb)` before drawing — same instance, no RAM copy.
- Does **not** present or own the window; Canvas / `OpenGLWindowHandler` still owns present/poll.
- Windowed `fillRect` / `setPixel` go through GPU scissor+clear and skip the CPU shadow; headless still dual-writes for dump.
- Not registered on a factory this pass (implementation only).
- String `setFont('slug')` needs the tubes `font` container binding (FontManager); pass a `GFXFont` instance when running outside the app.

# Related

- tubes `.okf/core/rendering.md` + `.okf/core/fonts.md`
- [OgxFramebuffer](opengl-framebuffer.md)
- [OpenGL VSync](vsync.md)
- [No GL readback yet](../traps/no-gl-readback.md)
