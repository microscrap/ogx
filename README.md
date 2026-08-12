# microscrap/ogx — OpenGL Deferred framebuffer for tubes

> **Docs:** companion to [microscrap/glfw](https://scrapyard-io.projectsaturnstudios.com/ecosystem/microscrap/glfw/0.7.x/overview) + [microscrap/open-gl](https://scrapyard-io.projectsaturnstudios.com/ecosystem/microscrap/open-gl/0.7.x/overview). Ecosystem page for ogx may follow.

Composer package remains **`microscrap/ogx`**. Registers tubes framebuffer driver key **`open-gl`** as [`OgxFramebuffer`](https://github.com/scrapyard-io/tubes) (extends tubes `DeferredFramebuffer`, implements `OpenGLFramebuffer` marker). GLFW is the context host (see glfw README later for window pairing).

* GLFW owns the window/context (`microscrap/glfw`)
* Draws go through `microscrap/open-gl` (`GL::*`)
* Default headless = hidden GLFW window + GL context
* Windowed = `OgxFramebuffer::attachedTo($glfwWindow, …)`
* `OpenGLWindowHandler::setVsync(bool)` — GLFW `swapInterval` 1/0. On macOS, `glfwSwapInterval(0)` is ignored; `DarwinCglSwapInterval` sets CGL `kCGLCPSwapInterval` **when the interval changes** (not every present). Linux uses GLFW only.
* Windowed `fill` / `fillRectRaw` skip the CPU shadow (GPU scissor+clear is the on-screen path). Headless dump still dual-writes.

```bash
composer require microscrap/ogx
php workshop vendor:publish --tag=tubes-framebuffers-open-gl
# or: php workshop install:gfx open-gl
```

```php
Framebuffer::driver('open-gl')
    ->size(320, 240)
    ->format($spec)
    ->create();
```

## Requirements

* PHP 8.4+
* `ext-glfw`, `ext-opengl`
* `microscrap/glfw` ^0.7, `microscrap/open-gl` ^0.7, `scrapyard-io/tubes` ^0.7

## License

MIT
