# Log

## 2026-08-12

* **VSync toggle**: `OpenGLWindowHandler::setVsync` + `OgxFramebuffer::setSwapInterval`. `bindContext()` uses the stored interval (no longer hardcodes `1`).
* **Darwin unlock**: `DarwinCglSwapInterval` sets CGL `kCGLCPSwapInterval` when the interval changes — `glfwSwapInterval(0)` does not unlock macOS NSOpenGL. Do not call CGL on every present. Trap [darwin-swap-interval](traps/darwin-swap-interval.md).
* **VSync core**: [OpenGL VSync](core/vsync.md) — CGL on interval change only; windowed shadow skip; Uncapped must exceed the panel (verified 2026-08-12).

## 2026-08-11

* **Perf (draft)**: Headless PanelIC flush — dirty rects + PARTIAL dumps; RGBA→RGB565 via chunked `pack()` (old `packShadow` treated RGBA low-16 as RGB565). `damageGranularity()` pixel when headless; `OpenGLRenderer2D` circles use `deferDirty()`. Amended [OgxFramebuffer](core/opengl-framebuffer.md).

## 2026-08-09

* **Implement (draft)**: [OpenGLInputHandler](core/opengl-input-handler.md) — tubes `InputHandler` for open-gl; `OpenGLWindowHandler::pollNative` fans out after `Window::pollEvents` into glfw `Input` device snapshots (keyboard/mouse/GamePad/GameController). Pest `OpenGLInputHandlerTest`. Trap: [GLFW enum aliases vs PHP 8.4](traps/glfw-enum-aliases.md); local `GlfwAxisIndex`.
* **Amend (draft)**: [OpenGLRenderer2D](core/opengl-renderer2d.md) — `use DrawsText` for tubes Fonts / DrawingAPI text surface (ClassicFont + setFont).
* **Implement (draft)**: [OpenGLRenderer2D](core/opengl-renderer2d.md) — full DrawingAPI against borrowed framebuffer (Bresenham / Adafruit scan). No factory wire-up.
* **Implement (draft)**: [OpenGLWindowHandler](core/opengl-window-handler.md) native boot — visible GLFW + `OgxFramebuffer::attachedTo`; present swaps; [poll ownership](traps/present-vs-poll.md). Pest open/present/poll/close path.
* **Verify (draft)**: [OpenGLWindowHandler](core/opengl-window-handler.md) + provider window `extend('open-gl')` / `tubes-windows-open-gl`; Pest handler smoke green; ecosystem overview/usage updated.
* **Amend (draft)**: Registry key renamed **`ogx` → `open-gl`**; `OgxFramebuffer extends DeferredFramebuffer` + `implements OpenGLFramebuffer`; publish stub `tubes-framebuffers-open-gl`; `fill(int)` replaces `clear(int)`.
* Initial `microscrap/ogx` 0.7.0 scaffold: `OgxFramebuffer` + `extendDeferred('ogx')`; depends on glfw 0.7 + open-gl 0.7 + tubes. Concrete named Ogx* to avoid Darwin collision with tubes `OpenGLFramebuffer`.
