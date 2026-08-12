---
okf_version: "0.2"
---

# microscrap/ogx Knowledge Bundle

OpenGL Deferred framebuffer companion for tubes (`extendDeferred('open-gl')`). Composer package: `microscrap/ogx`.

**Trust rule:** Prefer `status: stable`. New concepts stay `status: draft` until verified.
**Placement:** Package root `.okf/` only.
**Scope:** Framebuffer + WindowHandler + `OpenGLInputHandler` (Human Input) + `OpenGLRenderer2D` DrawingAPI. Not bindings (see glfw / open-gl). Not Fabricate GFX / Canvas wire-up.

# Orientation

* [Package (0.7)](orientation/package.md)

# Core

* [OgxFramebuffer](core/opengl-framebuffer.md)
* [OpenGLWindowHandler](core/opengl-window-handler.md)
* [OpenGL VSync](core/vsync.md) - `setVsync` / CGL when the interval changes; Uncapped must exceed the panel. (`draft`)
* [OpenGLInputHandler](core/opengl-input-handler.md)
* [OpenGLRenderer2D](core/opengl-renderer2d.md)
* [OgxServiceProvider](core/service-provider.md)

# Conventions

* [Registration key open-gl](conventions/registration-key.md)

# Traps

* [Retina drawable size](traps/retina-drawable-size.md)
* [No GL readback yet](traps/no-gl-readback.md)
* [Concrete vs OpenGLFramebuffer casing](traps/darwin-classname-collision.md)
* [Present vs poll ownership](traps/present-vs-poll.md)
* [GLFW binding enum aliases vs PHP 8.4](traps/glfw-enum-aliases.md)
* [macOS glfwSwapInterval(0) is ignored](traps/darwin-swap-interval.md)

# Log

* [Directory update log](log.md)
