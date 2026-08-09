<?php

use Microscrap\GFX\OGX\OgxFramebuffer;
use ScrapyardIO\Tubes\Contracts\Framebuffers\DeferredFramebuffer;
use ScrapyardIO\Tubes\Contracts\Framebuffers\Enums\BitDepth;
use ScrapyardIO\Tubes\Contracts\Framebuffers\Enums\Endianness;
use ScrapyardIO\Tubes\Contracts\Framebuffers\Enums\FramebufferKind;
use ScrapyardIO\Tubes\Contracts\Framebuffers\Enums\PixelFormat;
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

    $bytes = $buffer->flush(ogxRowMajor());

    expect($bytes)->toBeString()
        ->and(strlen($bytes))->toBe(4 * 2 * 4);
});
