<?php

namespace Microscrap\GFX\OGX;

use Microscrap\Bindings\GLFW\Context;
use Microscrap\Bindings\GLFW\DataObjects\GlfwWindow;
use Microscrap\Bindings\GLFW\Enums\TrueFalse;
use Microscrap\Bindings\GLFW\Enums\WindowHint;
use Microscrap\Bindings\GLFW\Error;
use Microscrap\Bindings\GLFW\Init;
use Microscrap\Bindings\GLFW\Window;
use Microscrap\Bindings\OpenGL\Enums\ClearBufferMask;
use Microscrap\Bindings\OpenGL\Enums\EnableCap;
use Microscrap\Bindings\OpenGL\GL;
use ScrapyardIO\Tubes\Contracts\Framebuffers\DamageGranularity;
use ScrapyardIO\Tubes\Contracts\Framebuffers\DumpedBuffer;
use ScrapyardIO\Tubes\Contracts\Framebuffers\Enums\BitDepth;
use ScrapyardIO\Tubes\Contracts\Framebuffers\Enums\Endianness;
use ScrapyardIO\Tubes\Contracts\Framebuffers\Enums\PixelFormat;
use ScrapyardIO\Tubes\Contracts\Framebuffers\Enums\RenderType;
use ScrapyardIO\Tubes\Contracts\Framebuffers\FormatSpec;
use ScrapyardIO\Tubes\Contracts\Framebuffers\OpenGLFramebuffer;
use ScrapyardIO\Tubes\Framebuffers\DeferredFramebuffer;

/**
 * Tubes OpenGL Deferred framebuffer (driver key `open-gl`).
 *
 * GLFW owns the window/context; draws go through microscrap/open-gl.
 * Patterns (headless hidden window, attachedTo, Retina sync) reference
 * historical glfw-gfx GLFWOpenGLFramebuffer — without Fabricate PixelGrid.
 *
 * Until ext-opengl exposes readback, dump/getPixel use a CPU shadow of logical
 * pixels dual-written with scissor+clear presents.
 */
class OgxFramebuffer extends DeferredFramebuffer implements OpenGLFramebuffer
{
    protected ?GlfwWindow $native_window = null;

    protected bool $owns_window = false;

    protected int $framebuffer_width = 0;

    protected int $framebuffer_height = 0;

    protected float $content_scale_x = 1.0;

    protected float $content_scale_y = 1.0;

    /** @var array<int, int> logical pixel colors (ARGB-ish int) */
    protected array $shadow = [];

    public function __construct(
        int $width,
        int $height,
        FormatSpec $format_spec,
        ?GlfwWindow $attach_to = null,
    ) {
        parent::__construct($width, $height, $format_spec);

        if (! extension_loaded('glfw')) {
            throw OgxException::extensionMissing('glfw');
        }

        if (! extension_loaded('opengl')) {
            throw OgxException::extensionMissing('opengl');
        }

        $this->shadow = array_fill(0, max(0, $width * $height), 0);

        if (! is_null($attach_to)) {
            $this->native_window = $attach_to;
            $this->owns_window = false;
            $this->bindContext();

            return;
        }

        $this->native_window = $this->createHiddenWindow($width, $height);
        $this->owns_window = true;
        $this->bindContext();
    }

    public function __destruct()
    {
        if ($this->owns_window && ! is_null($this->native_window)) {
            Window::destroyWindow($this->native_window);
            $this->native_window = null;
        }
    }

    public static function sized(int $width, int $height, FormatSpec $host_format): static
    {
        return new static($width, $height, $host_format);
    }

    public static function attachedTo(
        GlfwWindow $window,
        FormatSpec $format_spec,
        int $width,
        int $height,
    ): static {
        return new static($width, $height, $format_spec, $window);
    }

    public static function rgbaSpec(): FormatSpec
    {
        return new FormatSpec(PixelFormat::ROW_MAJOR, BitDepth::B32, endianness: Endianness::MSB);
    }

    public function nativeWindow(): ?GlfwWindow
    {
        return $this->native_window;
    }

    public function isHeadless(): bool
    {
        return $this->owns_window;
    }

    public function syncDrawableSize(): static
    {
        $window = $this->requireWindow();
        Context::makeContextCurrent($window);

        $fb = Window::getFramebufferSize($window);
        $this->framebuffer_width = max(1, (int) ($fb['width'] ?? $this->width));
        $this->framebuffer_height = max(1, (int) ($fb['height'] ?? $this->height));
        $this->content_scale_x = $this->framebuffer_width / max(1, $this->width);
        $this->content_scale_y = $this->framebuffer_height / max(1, $this->height);

        GL::viewport(0, 0, $this->framebuffer_width, $this->framebuffer_height);

        return $this;
    }

    /**
     * Engine clear of the whole drawable (replaces the old clear(int $color) API).
     */
    public function fill(int $color): static
    {
        $this->shadow = array_fill(0, $this->width * $this->height, $color);
        $this->requireWindow();
        $this->applyClearColor($color);
        GL::disable(EnableCap::GL_SCISSOR_TEST);
        GL::clear(ClearBufferMask::GL_COLOR_BUFFER_BIT);

        return $this;
    }

    public function fillRectRaw(int $x, int $y, int $width, int $height, int $color): static
    {
        if (($width <= 0) || ($height <= 0)) {
            return $this;
        }

        $left = max(0, $x);
        $top = max(0, $y);
        $right = min($this->width, $x + $width);
        $bottom = min($this->height, $y + $height);
        $cw = $right - $left;
        $ch = $bottom - $top;

        if ($cw <= 0 || $ch <= 0) {
            return $this;
        }

        for ($py = $top; $py < $bottom; $py++) {
            for ($px = $left; $px < $right; $px++) {
                $this->shadow[($py * $this->width) + $px] = $color;
            }
        }

        $this->glFillRect($left, $top, $cw, $ch, $color);

        return $this;
    }

    public function getPixel(int $x, int $y): int
    {
        if (($x < 0) || ($y < 0) || ($x >= $this->width) || ($y >= $this->height)) {
            return 0;
        }

        return $this->shadow[($y * $this->width) + $x] ?? 0;
    }

    public function setPixel(int $x, int $y, int $value): static
    {
        if (($x < 0) || ($y < 0) || ($x >= $this->width) || ($y >= $this->height)) {
            return $this;
        }

        $this->shadow[($y * $this->width) + $x] = $value;
        $this->glFillRect($x, $y, 1, 1, $value);

        return $this;
    }

    public function setSegment(int $x, int $y, int $width, int $height, int $color): static
    {
        return $this->fillRectRaw($x, $y, $width, $height, $color);
    }

    /**
     * Swap the drawable. Does **not** pump events — {@see OpenGLWindowHandler::pollNative()}
     * (or an explicit {@see Window::pollEvents()}) owns the GLFW event queue so windowed
     * Canvas loops do not double-poll when calling present()->pollEvents().
     */
    public function present(): static
    {
        $window = $this->requireWindow();
        Context::makeContextCurrent($window);
        $this->syncDrawableSize();
        Context::swapBuffers($window);

        return $this;
    }

    public function dump(?int $layer = null): string
    {
        return $this->packShadow($this->host_format);
    }

    /**
     * @return string|array<int, DumpedBuffer>
     */
    public function flush(FormatSpec $spec, bool $as_array = false): string|array
    {
        $bytes = $this->packShadow($spec);

        if (! $as_array) {
            return $bytes;
        }

        return [
            new DumpedBuffer(
                RenderType::FULL,
                $spec,
                $bytes,
                width: $this->width,
                height: $this->height,
            ),
        ];
    }

    public function damageGranularity(): DamageGranularity
    {
        return DamageGranularity::wholeSurface($this->width, $this->height);
    }

    public function preservesContentsOnPresent(): bool
    {
        return false;
    }

    protected function bindContext(): void
    {
        $window = $this->requireWindow();
        Context::makeContextCurrent($window);
        Context::swapInterval(1);
        $this->syncDrawableSize();
    }

    protected function createHiddenWindow(int $width, int $height): GlfwWindow
    {
        if (! Init::init()) {
            $error = Error::getError();

            throw OgxException::glfwInitFailed((string) ($error['description'] ?? ''));
        }

        Window::defaultWindowHints();
        Window::windowHint(WindowHint::GLFW_VISIBLE, TrueFalse::GLFW_FALSE->value);
        Window::windowHint(WindowHint::GLFW_CONTEXT_VERSION_MAJOR, 2);
        Window::windowHint(WindowHint::GLFW_CONTEXT_VERSION_MINOR, 1);

        $window = Window::createWindow($width, $height, 'ScrapyardIO ogx headless');

        if (is_null($window)) {
            $error = Error::getError();

            throw OgxException::windowCreateFailed((string) ($error['description'] ?? ''));
        }

        return $window;
    }

    protected function glFillRect(int $x, int $y, int $w, int $h, int $color): void
    {
        $this->requireWindow();
        $this->syncDrawableSize();

        $px = (int) round($x * $this->content_scale_x);
        $py = (int) round($y * $this->content_scale_y);
        $pw = max(1, (int) round($w * $this->content_scale_x));
        $ph = max(1, (int) round($h * $this->content_scale_y));
        $gl_y = $this->framebuffer_height - $py - $ph;

        $this->applyClearColor($color);
        GL::enable(EnableCap::GL_SCISSOR_TEST);
        GL::scissor($px, $gl_y, $pw, $ph);
        GL::clear(ClearBufferMask::GL_COLOR_BUFFER_BIT);
        GL::disable(EnableCap::GL_SCISSOR_TEST);
    }

    protected function applyClearColor(int $color): void
    {
        $r = (($color >> 24) & 0xFF) / 255.0;
        $g = (($color >> 16) & 0xFF) / 255.0;
        $b = (($color >> 8) & 0xFF) / 255.0;
        $a = ($color & 0xFF) / 255.0;

        GL::clearColor($r, $g, $b, $a);
    }

    protected function packShadow(FormatSpec $spec): string
    {
        $bytes = '';

        foreach ($this->shadow as $color) {
            $bytes .= match ($spec->bit_depth) {
                BitDepth::B8 => chr($color & 0xFF),
                BitDepth::B16 => (($spec->endianness ?? Endianness::MSB) === Endianness::LSB)
                    ? chr($color & 0xFF).chr(($color >> 8) & 0xFF)
                    : chr(($color >> 8) & 0xFF).chr($color & 0xFF),
                BitDepth::B24 => chr(($color >> 16) & 0xFF).chr(($color >> 8) & 0xFF).chr($color & 0xFF),
                BitDepth::B32 => chr(($color >> 24) & 0xFF)
                    .chr(($color >> 16) & 0xFF)
                    .chr(($color >> 8) & 0xFF)
                    .chr($color & 0xFF),
                default => chr(($color >> 16) & 0xFF).chr(($color >> 8) & 0xFF).chr($color & 0xFF),
            };
        }

        return $bytes;
    }

    protected function requireWindow(): GlfwWindow
    {
        if (is_null($this->native_window)) {
            throw OgxException::missingWindow();
        }

        return $this->native_window;
    }
}
