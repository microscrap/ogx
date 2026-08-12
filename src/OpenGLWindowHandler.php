<?php

namespace Microscrap\GFX\OGX;

use Microscrap\Bindings\GLFW\Context;
use Microscrap\Bindings\GLFW\DataObjects\GlfwWindow;
use Microscrap\Bindings\GLFW\Enums\TrueFalse;
use Microscrap\Bindings\GLFW\Enums\WindowHint;
use Microscrap\Bindings\GLFW\Error;
use Microscrap\Bindings\GLFW\Init;
use Microscrap\Bindings\GLFW\Window;
use ScrapyardIO\Tubes\Contracts\Framebuffers\DeferredFramebuffer;
use ScrapyardIO\Tubes\Contracts\Framebuffers\FormatSpec;
use ScrapyardIO\Tubes\Windows\WindowException;
use ScrapyardIO\Tubes\Windows\WindowHandler;

/**
 * OpenGL / GLFW OS window driver (registry slug open-gl).
 *
 * FormatSpec matches {@see OgxFramebuffer::rgbaSpec()}.
 * Present path: OgxFramebuffer::present() swapBuffers — no PHP flush().
 * Event pump: {@see pollNative()} owns glfwPollEvents then fans out to
 * {@see OpenGLInputHandler} (present does not poll).
 */
class OpenGLWindowHandler extends WindowHandler
{
    protected static bool $glfw_initialized = false;

    protected ?GlfwWindow $native_window = null;

    protected bool $owns_window = false;

    protected ?OpenGLInputHandler $input_handler = null;

    protected bool $vsync = true;

    protected bool $vsyncPushed = false;

    protected function defineFormatSpec(): FormatSpec
    {
        return OgxFramebuffer::rgbaSpec();
    }

    protected function bootNative(): void
    {
        if (! extension_loaded('glfw')) {
            throw new WindowException('Required PHP extension [glfw] is not loaded.');
        }

        if (! extension_loaded('opengl')) {
            throw new WindowException('Required PHP extension [opengl] is not loaded.');
        }

        if (! static::$glfw_initialized) {
            if (! Init::init()) {
                $error = Error::getError();

                throw new WindowException(
                    'glfwInit failed for OpenGLWindowHandler'
                    .((string) ($error['description'] ?? '') !== '' ? ': '.$error['description'] : ''),
                );
            }
            static::$glfw_initialized = true;
        }

        Window::defaultWindowHints();
        Window::windowHint(WindowHint::GLFW_VISIBLE, TrueFalse::GLFW_TRUE->value);
        Window::windowHint(WindowHint::GLFW_CONTEXT_VERSION_MAJOR, 2);
        Window::windowHint(WindowHint::GLFW_CONTEXT_VERSION_MINOR, 1);

        $window = Window::createWindow($this->width, $this->height, $this->title);

        if (is_null($window)) {
            $error = Error::getError();

            throw new WindowException(
                "Could not create a GLFW window ({$this->width}x{$this->height})"
                .((string) ($error['description'] ?? '') !== '' ? ': '.$error['description'] : ''),
            );
        }

        Context::makeContextCurrent($window);
        Context::swapInterval($this->vsync ? 1 : 0);
        DarwinCglSwapInterval::apply($this->vsync ? 1 : 0);
        $this->vsyncPushed = true;

        $this->native_window = $window;
        $this->owns_window = true;
        $this->inputHandler()->attach($window);
    }

    protected function bindFramebuffer(): DeferredFramebuffer
    {
        if (is_null($this->native_window)) {
            throw new WindowException('OpenGLWindowHandler has no native window for bindFramebuffer().');
        }

        $framebuffer = OgxFramebuffer::attachedTo(
            $this->native_window,
            $this->formatSpec(),
            $this->width(),
            $this->height(),
        );
        $framebuffer->setSwapInterval($this->vsync ? 1 : 0);

        return $framebuffer;
    }

    protected function presentNative(): void
    {
        $framebuffer = $this->framebuffer();
        if (! $framebuffer instanceof OgxFramebuffer) {
            throw new WindowException('OpenGLWindowHandler expected an OgxFramebuffer.');
        }

        $framebuffer->present();
    }

    protected function pollNative(): void
    {
        Window::pollEvents();
        $this->inputHandler()->poll();
    }

    public function shouldClose(): bool
    {
        if (is_null($this->native_window)) {
            return true;
        }

        return Window::windowShouldClose($this->native_window);
    }

    /**
     * Drop the attached framebuffer before destroying the GLFW window.
     */
    public function close(): static
    {
        if (! $this->opened) {
            return $this;
        }

        $this->framebuffer = null;
        $this->destroyNative();
        $this->opened = false;

        return $this;
    }

    protected function destroyNative(): void
    {
        if (! is_null($this->input_handler)) {
            $this->input_handler->detach();
        }

        if ($this->owns_window && ! is_null($this->native_window)) {
            Window::destroyWindow($this->native_window);
        }

        $this->native_window = null;
        $this->owns_window = false;
        // Do not glfwTerminate — headless OgxFramebuffer::sized() may still need GLFW.
    }

    public function glfwWindow(): ?GlfwWindow
    {
        return $this->native_window;
    }

    /**
     * GLFW swap interval: on = 1 (tear-free), off = 0 (app FramePacer owns the cap).
     * On Darwin, CGL swap interval is applied only when this value changes.
     */
    public function setVsync(bool $on): static
    {
        if ($this->vsync === $on && $this->vsyncPushed) {
            return $this;
        }

        $this->vsync = $on;
        $this->vsyncPushed = true;
        $interval = $on ? 1 : 0;

        if ($this->framebuffer instanceof OgxFramebuffer) {
            $this->framebuffer->setSwapInterval($interval);

            return $this;
        }

        if (! is_null($this->native_window)) {
            Context::makeContextCurrent($this->native_window);
            Context::swapInterval($interval);
            DarwinCglSwapInterval::apply($interval);
        }

        return $this;
    }

    public function vsync(): bool
    {
        return $this->vsync;
    }

    /**
     * Companion human-input driver. Bound to the native window on {@see open()}.
     * Wrap with {@see \ScrapyardIO\Tubes\HumanInput\EngineInput} for the host API.
     */
    public function inputHandler(): OpenGLInputHandler
    {
        return $this->input_handler ??= new OpenGLInputHandler;
    }
}
