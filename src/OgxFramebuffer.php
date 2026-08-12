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
use ScrapyardIO\Tubes\Framebuffers\PixelStore;

/**
 * Tubes OpenGL Deferred framebuffer (driver key `open-gl`).
 *
 * GLFW owns the window/context; draws go through microscrap/open-gl.
 * Until ext-opengl exposes readback, dump/getPixel use a CPU shadow of logical
 * pixels dual-written with scissor+clear presents.
 *
 * Headless PanelIC: dirty rects → {@see RenderType::PARTIAL} dumps; host RGBA
 * words pack to IC FormatSpec (fast ROW_MAJOR B16, not per-pixel PixelStore).
 */
class OgxFramebuffer extends DeferredFramebuffer implements OpenGLFramebuffer
{
    protected ?GlfwWindow $native_window = null;

    protected bool $owns_window = false;

    protected int $framebuffer_width = 0;

    protected int $framebuffer_height = 0;

    protected float $content_scale_x = 1.0;

    protected float $content_scale_y = 1.0;

    /** @var array<int, int> logical pixel colors (0xRRGGBBAA) */
    protected array $shadow = [];

    /**
     * Inclusive dirty rectangles [left, top, right, bottom] — coalesced at flush.
     *
     * @var array<int, array{0: int, 1: int, 2: int, 3: int}>
     */
    protected array $dirty_regions = [];

    protected int $dirty_defer_depth = 0;

    /**
     * GLFW swap interval applied in {@see bindContext()} (1 = vsync, 0 = off).
     */
    protected int $swapInterval = 1;

    protected bool $swapIntervalPushed = false;

    /**
     * @var array{0: int, 1: int, 2: int, 3: int}|null
     */
    protected ?array $deferred_dirty_union = null;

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

    /**
     * 0 = vsync off, 1 = vsync on. Native CGL/GLFW calls run only when the interval changes.
     */
    public function setSwapInterval(int $interval): static
    {
        $interval = $interval <= 0 ? 0 : 1;

        if ($this->swapInterval === $interval && $this->swapIntervalPushed) {
            return $this;
        }

        $this->swapInterval = $interval;
        $this->swapIntervalPushed = true;

        if (! is_null($this->native_window)) {
            Context::makeContextCurrent($this->native_window);
            Context::swapInterval($this->swapInterval);
            DarwinCglSwapInterval::apply($this->swapInterval);
        }

        return $this;
    }

    public function swapInterval(): int
    {
        return $this->swapInterval;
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
        if ($this->isHeadless()) {
            $this->shadow = array_fill(0, $this->width * $this->height, $color);
        }
        $this->requireWindow();
        $this->applyClearColor($color);
        GL::disable(EnableCap::GL_SCISSOR_TEST);
        GL::clear(ClearBufferMask::GL_COLOR_BUFFER_BIT);
        $this->markAllDirty();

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

        // Windowed present is GPU scissor+clear + swap. The CPU shadow is only
        // for headless dump/getPixel (no GL readback yet).
        if ($this->isHeadless()) {
            for ($py = $top; $py < $bottom; $py++) {
                for ($px = $left; $px < $right; $px++) {
                    $this->shadow[($py * $this->width) + $px] = $color;
                }
            }
        }

        $this->glFillRect($left, $top, $cw, $ch, $color);
        $this->markDirty($left, $top, $right - 1, $bottom - 1);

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

        if ($this->isHeadless()) {
            $this->shadow[($y * $this->width) + $x] = $value;
        }
        $this->glFillRect($x, $y, 1, 1, $value);
        $this->markDirty($x, $y, $x, $y);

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
        return $this->packRgbaWords($this->shadow, $this->width, $this->height, $this->host_format);
    }

    /**
     * @return string|array<int, DumpedBuffer>
     */
    public function flush(FormatSpec $spec, bool $as_array = false): string|array
    {
        if (! $this->isHeadless()) {
            $this->present();

            return $as_array ? [] : '';
        }

        if ($this->dirty_regions === []) {
            return $as_array ? [] : '';
        }

        $regions = $this->coalesceDirtyRegions($this->dirty_regions);
        $this->dirty_regions = [];

        $whole = count($regions) === 1
            && $regions[0][0] === 0
            && $regions[0][1] === 0
            && $regions[0][2] === ($this->width - 1)
            && $regions[0][3] === ($this->height - 1);

        if ($whole) {
            $bytes = $this->packRgbaWords($this->shadow, $this->width, $this->height, $spec);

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

        $updates = [];

        foreach ($regions as [$left, $top, $right, $bottom]) {
            $regionW = ($right - $left) + 1;
            $regionH = ($bottom - $top) + 1;
            $words = $this->sliceShadow($left, $top, $regionW, $regionH);
            $bytes = $this->packRgbaWords($words, $regionW, $regionH, $spec);

            $updates[] = new DumpedBuffer(
                RenderType::PARTIAL,
                $spec,
                $bytes,
                origin_x: $left,
                origin_y: $top,
                width: $regionW,
                height: $regionH,
            );
        }

        if (! $as_array) {
            $joined = '';
            foreach ($updates as $frame) {
                $joined .= $frame->raw_data;
            }

            return $joined;
        }

        return $updates;
    }

    /**
     * @param  callable(): void  $draw
     */
    public function deferDirty(callable $draw): static
    {
        $this->dirty_defer_depth++;

        try {
            $draw();
        } finally {
            $this->dirty_defer_depth--;

            if ($this->dirty_defer_depth === 0 && ! is_null($this->deferred_dirty_union)) {
                [$left, $top, $right, $bottom] = $this->deferred_dirty_union;
                $this->deferred_dirty_union = null;
                $this->markDirty($left, $top, $right, $bottom);
            }
        }

        return $this;
    }

    public function damageGranularity(): DamageGranularity
    {
        if ($this->isHeadless()) {
            return DamageGranularity::pixel($this->width, $this->height);
        }

        return DamageGranularity::wholeSurface($this->width, $this->height);
    }

    public function preservesContentsOnPresent(): bool
    {
        // CPU shadow survives swap; headless PanelIC can erase/prime for PARTIAL.
        return $this->isHeadless();
    }

    public function markAllDirty(): static
    {
        $this->deferred_dirty_union = null;
        $this->dirty_regions = [[0, 0, $this->width - 1, $this->height - 1]];

        return $this;
    }

    protected function markDirty(int $left, int $top, int $right, int $bottom): void
    {
        $left = max(0, $left);
        $top = max(0, $top);
        $right = min($this->width - 1, $right);
        $bottom = min($this->height - 1, $bottom);

        if (($left > $right) || ($top > $bottom)) {
            return;
        }

        if ($this->dirty_defer_depth > 0) {
            if (is_null($this->deferred_dirty_union)) {
                $this->deferred_dirty_union = [$left, $top, $right, $bottom];

                return;
            }

            $this->deferred_dirty_union[0] = min($this->deferred_dirty_union[0], $left);
            $this->deferred_dirty_union[1] = min($this->deferred_dirty_union[1], $top);
            $this->deferred_dirty_union[2] = max($this->deferred_dirty_union[2], $right);
            $this->deferred_dirty_union[3] = max($this->deferred_dirty_union[3], $bottom);

            return;
        }

        $this->dirty_regions[] = [$left, $top, $right, $bottom];
    }

    /**
     * @param  array<int, array{0: int, 1: int, 2: int, 3: int}>  $regions
     * @return array<int, array{0: int, 1: int, 2: int, 3: int}>
     */
    protected function coalesceDirtyRegions(array $regions): array
    {
        if ($regions === []) {
            return [];
        }

        $pending = array_values($regions);
        $merged = [];

        while ($pending !== []) {
            [$left, $top, $right, $bottom] = array_shift($pending);
            $grew = true;

            while ($grew) {
                $grew = false;
                $next = [];

                foreach ($pending as $rect) {
                    [$rl, $rt, $rr, $rb] = $rect;
                    $overlaps = ! ($rr < $left - 1 || $rl > $right + 1 || $rb < $top - 1 || $rt > $bottom + 1);

                    if ($overlaps) {
                        $left = min($left, $rl);
                        $top = min($top, $rt);
                        $right = max($right, $rr);
                        $bottom = max($bottom, $rb);
                        $grew = true;
                    } else {
                        $next[] = $rect;
                    }
                }

                $pending = $next;
            }

            $merged[] = [$left, $top, $right, $bottom];
        }

        return $merged;
    }

    /**
     * @return array<int, int>
     */
    protected function sliceShadow(int $x, int $y, int $width, int $height): array
    {
        $words = [];

        for ($row = 0; $row < $height; $row++) {
            $src = (($y + $row) * $this->width) + $x;
            for ($col = 0; $col < $width; $col++) {
                $words[] = $this->shadow[$src + $col] ?? 0;
            }
        }

        return $words;
    }

    /**
     * Pack shadow / region words (0xRRGGBBAA) into a target FormatSpec byte stream.
     *
     * @param  array<int, int>  $words
     */
    protected function packRgbaWords(array $words, int $width, int $height, FormatSpec $spec): string
    {
        if (
            $spec->pixel_format === PixelFormat::ROW_MAJOR
            && $spec->bit_depth === BitDepth::B32
            && ($spec->endianness ?? Endianness::MSB) === Endianness::MSB
        ) {
            return $this->packWordChunks($words, 'N*');
        }

        if (
            $spec->pixel_format === PixelFormat::ROW_MAJOR
            && $spec->bit_depth === BitDepth::B16
        ) {
            $msb = ($spec->endianness ?? Endianness::MSB) !== Endianness::LSB;
            $packed = [];

            foreach ($words as $word) {
                $r = ($word >> 24) & 0xFF;
                $g = ($word >> 16) & 0xFF;
                $b = ($word >> 8) & 0xFF;
                $packed[] = (($r & 0xF8) << 8) | (($g & 0xFC) << 3) | ($b >> 3);
            }

            return $this->packWordChunks($packed, $msb ? 'n*' : 'v*');
        }

        $temp = new PixelStore($width, $height, $spec, 1);
        $i = 0;

        for ($row = 0; $row < $height; $row++) {
            for ($col = 0; $col < $width; $col++) {
                $temp->setPixel($col, $row, $words[$i] ?? 0);
                $i++;
            }
        }

        return $temp->dump();
    }

    /**
     * @param  array<int, int>  $words
     */
    protected function packWordChunks(array $words, string $format): string
    {
        if ($words === []) {
            return '';
        }

        $bytes = '';
        $chunkSize = 512;

        for ($offset = 0, $count = count($words); $offset < $count; $offset += $chunkSize) {
            $chunk = array_slice($words, $offset, $chunkSize);
            $bytes .= pack($format, ...$chunk);
        }

        return $bytes;
    }

    protected function bindContext(): void
    {
        $window = $this->requireWindow();
        Context::makeContextCurrent($window);
        Context::swapInterval($this->swapInterval);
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

    protected function requireWindow(): GlfwWindow
    {
        if (is_null($this->native_window)) {
            throw OgxException::missingWindow();
        }

        return $this->native_window;
    }
}
