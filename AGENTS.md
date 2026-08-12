# AGENTS.md — microscrap/ogx

**Always read `.okf/index.md` first** before changing this package.

## Role

Tubes companion: Deferred framebuffer + Window slug **`open-gl`** (`OgxFramebuffer` + `OpenGLWindowHandler`), Human Input (`OpenGLInputHandler`), and `OpenGLRenderer2D` DrawingAPI.

## Rules

* Depends on `microscrap/glfw` + `microscrap/open-gl` + tubes — not Fabricate GFX registries.
* Prefer static wrappers (`GL::`, `Window::`, `Input::`) over global helpers to avoid `gl*` load-order clashes.
* No class-level constants; backed enums only; prefer `is_null()`.
* Patterns may reference historical `glfw-gfx` logic; do not reintroduce Fabricate `PixelGrid` / `extend()`.
* Never name the concrete `OpenGlFramebuffer` — Darwin case-folds it onto the tubes interface; use `OgxFramebuffer`.
* `OgxFramebuffer::present()` swaps only; `OpenGLWindowHandler::pollNative()` owns `glfwPollEvents` then fans out to `OpenGLInputHandler::poll()` (samples glfw `Input` — never double-polls).
* `setVsync(bool)` / `setSwapInterval(0|1)` — Darwin CGL swap interval **when the value changes**, not every present. Linux: GLFW `swapInterval` only. VSync OFF + Uncapped must be allowed to exceed the panel refresh.
* Windowed `fill` / `fillRectRaw` / `setPixel` skip the CPU shadow; headless dump still dual-writes.
* Human Input host: wrap `$windowHandler->inputHandler()` in tubes `EngineInput`. Not CircuitInput / GPIO.
* Do not `glfwTerminate` from the window handler — headless `::sized()` may still need GLFW.
* Text on `OpenGLRenderer2D` via tubes `DrawsText` — do not reimplement glyph blit locally.
