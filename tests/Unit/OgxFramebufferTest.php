<?php

use Microscrap\GFX\OGX\OgxFramebuffer;
use ScrapyardIO\Tubes\Contracts\Framebuffers\DeferredFramebuffer;
use ScrapyardIO\Tubes\Contracts\Framebuffers\Enums\BitDepth;
use ScrapyardIO\Tubes\Contracts\Framebuffers\Enums\Endianness;
use ScrapyardIO\Tubes\Contracts\Framebuffers\Enums\FramebufferKind;
use ScrapyardIO\Tubes\Contracts\Framebuffers\Enums\PixelFormat;
use ScrapyardIO\Tubes\Contracts\Framebuffers\Enums\RenderType;
use ScrapyardIO\Tubes\Contracts\Framebuffers\FormatSpec;
use ScrapyardIO\Tubes\Contracts\Framebuffers\OpenGLFramebuffer;
use ScrapyardIO\Tubes\Framebuffers\DeferredFramebuffer as DeferredFramebufferAbstract;
use ScrapyardIO\Tubes\Framebuffers\FramebufferManager;
use ScrapyardIO\Tubes\Framebuffers\PendingFramebuffer;

function ogxRowMajor(): FormatSpec
{
    return new FormatSpec(
        PixelFormat::ROW_MAJOR,
        BitDepth::B32,
        endianness: Endianness::MSB,
    );
}

test('OgxFramebuffer extends tubes DeferredFramebuffer abstract and OpenGL marker', function () {
    expect(is_a(OgxFramebuffer::class, OpenGLFramebuffer::class, true))->toBeTrue()
        ->and(is_a(OgxFramebuffer::class, DeferredFramebuffer::class, true))->toBeTrue()
        ->and(is_a(OgxFramebuffer::class, DeferredFramebufferAbstract::class, true))->toBeTrue();
});

test('sized builds a headless OpenGLFramebuffer', function () {
    if (! extension_loaded('glfw') || ! extension_loaded('opengl')) {
        $this->markTestSkipped('ext-glfw and ext-opengl are required');
    }

    $buffer = OgxFramebuffer::sized(8, 8, ogxRowMajor());

    expect($buffer)->toBeInstanceOf(OgxFramebuffer::class)
        ->and($buffer)->toBeInstanceOf(OpenGLFramebuffer::class)
        ->and($buffer)->toBeInstanceOf(DeferredFramebuffer::class)
        ->and($buffer->isHeadless())->toBeTrue()
        ->and($buffer->viewportWidth())->toBe(8)
        ->and($buffer->viewportHeight())->toBe(8);
});

test('extendDeferred open-gl creates via FramebufferManager', function () {
    if (! extension_loaded('glfw') || ! extension_loaded('opengl')) {
        $this->markTestSkipped('ext-glfw and ext-opengl are required');
    }

    $manager = new FramebufferManager;

    $manager->extendDeferred(
        'open-gl',
        fn (PendingFramebuffer $pending) => OgxFramebuffer::sized(
            $pending->widthValue(),
            $pending->heightValue(),
            $pending->hostFormatValue(),
        ),
    );

    $buffer = $manager->driver('open-gl')
        ->size(8, 8)
        ->format(ogxRowMajor())
        ->create();

    expect($buffer)->toBeInstanceOf(OgxFramebuffer::class)
        ->and($buffer)->toBeInstanceOf(OpenGLFramebuffer::class)
        ->and($manager->kindOf('open-gl'))->toBe(FramebufferKind::DEFERRED);
});

test('setPixel and flush round-trip via CPU shadow', function () {
    if (! extension_loaded('glfw') || ! extension_loaded('opengl')) {
        $this->markTestSkipped('ext-glfw and ext-opengl are required');
    }

    $buffer = OgxFramebuffer::sized(4, 2, ogxRowMajor());
    $buffer->setPixel(1, 0, 0xFF0000FF);

    expect($buffer->getPixel(1, 0))->toBe(0xFF0000FF);

    $frames = $buffer->flush(ogxRowMajor(), as_array: true);

    expect($frames)->toHaveCount(1)
        ->and($frames[0]->render_type)->toBe(RenderType::PARTIAL)
        ->and($frames[0]->origin_x)->toBe(1)
        ->and($frames[0]->origin_y)->toBe(0)
        ->and(strlen($frames[0]->raw_data))->toBe(4)
        ->and(bin2hex($frames[0]->raw_data))->toBe('ff0000ff');
});

test('markAllDirty flush emits FULL surface bytes', function () {
    if (! extension_loaded('glfw') || ! extension_loaded('opengl')) {
        $this->markTestSkipped('ext-glfw and ext-opengl are required');
    }

    $buffer = OgxFramebuffer::sized(4, 2, ogxRowMajor());
    $buffer->fill(0x000000FF);
    $bytes = $buffer->flush(ogxRowMajor());

    expect($bytes)->toBeString()
        ->and(strlen($bytes))->toBe(4 * 2 * 4);
});

test('flush to RGB565 packs RGBA words correctly and emits PARTIAL for local dirty', function () {
    if (! extension_loaded('glfw') || ! extension_loaded('opengl')) {
        $this->markTestSkipped('ext-glfw and ext-opengl are required');
    }

    $buffer = OgxFramebuffer::sized(8, 8, ogxRowMajor());
    $buffer->fill(0x000000FF);
    $buffer->flush(ogxRowMajor(), as_array: true);

    $rgb565 = new FormatSpec(
        PixelFormat::ROW_MAJOR,
        BitDepth::B16,
        endianness: Endianness::MSB,
    );

    $buffer->setSegment(2, 3, 3, 2, 0xFF0000FF);
    $frames = $buffer->flush($rgb565, as_array: true);

    expect($frames)->toHaveCount(1)
        ->and($frames[0]->render_type)->toBe(RenderType::PARTIAL)
        ->and($frames[0]->origin_x)->toBe(2)
        ->and($frames[0]->origin_y)->toBe(3)
        ->and($frames[0]->width)->toBe(3)
        ->and($frames[0]->height)->toBe(2)
        ->and(bin2hex($frames[0]->raw_data))->toBe(str_repeat('f800', 6));
});

test('headless damageGranularity is pixel-perfect for PanelIC partial', function () {
    if (! extension_loaded('glfw') || ! extension_loaded('opengl')) {
        $this->markTestSkipped('ext-glfw and ext-opengl are required');
    }

    $buffer = OgxFramebuffer::sized(16, 16, ogxRowMajor());

    expect($buffer->damageGranularity()->coversWholeSurface())->toBeFalse()
        ->and($buffer->damageGranularity()->isPixelPerfect())->toBeTrue();
});
