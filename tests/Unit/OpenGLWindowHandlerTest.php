<?php

use Microscrap\GFX\OGX\OgxFramebuffer;
use Microscrap\GFX\OGX\OpenGLWindowHandler;
use ScrapyardIO\Tubes\Canvas\OSWindow;
use ScrapyardIO\Tubes\Contracts\Framebuffers\Enums\BitDepth;
use ScrapyardIO\Tubes\Contracts\Framebuffers\Enums\Endianness;
use ScrapyardIO\Tubes\Contracts\Framebuffers\Enums\PixelFormat;
use ScrapyardIO\Tubes\Windows\WindowHandler;
use ScrapyardIO\Tubes\Windows\WindowManager;

test('OpenGLWindowHandler defines rgba FormatSpec at construct', function () {
    $handler = new OpenGLWindowHandler('demo', 320, 240);

    expect($handler)->toBeInstanceOf(WindowHandler::class)
        ->and($handler->title())->toBe('demo')
        ->and($handler->width())->toBe(320)
        ->and($handler->height())->toBe(240)
        ->and($handler->isOpen())->toBeFalse()
        ->and($handler->formatSpec())->toEqual(OgxFramebuffer::rgbaSpec())
        ->and($handler->formatSpec()->bit_depth)->toBe(BitDepth::B32)
        ->and($handler->formatSpec()->pixel_format)->toBe(PixelFormat::ROW_MAJOR)
        ->and($handler->formatSpec()->endianness)->toBe(Endianness::MSB);
});

test('WindowManager extend open-gl returns OpenGLWindowHandler via create', function () {
    $manager = new WindowManager;
    $manager->extend('open-gl', OpenGLWindowHandler::class);

    $window = $manager->driver('open-gl')
        ->title('gl')
        ->size(640, 480)
        ->create();

    expect($window->title())->toBe('gl')
        ->and($window->width())->toBe(640)
        ->and($window->height())->toBe(480)
        ->and($window->formatSpec()->bit_depth)->toBe(BitDepth::B32);
});

test('OpenGLWindowHandler open present poll close updates a visible window path', function () {
    if (! extension_loaded('glfw') || ! extension_loaded('opengl')) {
        $this->markTestSkipped('ext-glfw and ext-opengl are required');
    }

    $handler = new OpenGLWindowHandler('ogx-test', 64, 48);
    $handler->open();

    expect($handler->isOpen())->toBeTrue()
        ->and($handler->glfwWindow())->not->toBeNull();

    $fb = $handler->framebuffer();
    expect($fb)->toBeInstanceOf(OgxFramebuffer::class)
        ->and($fb->isHeadless())->toBeFalse()
        ->and($fb->nativeWindow())->toBe($handler->glfwWindow());

    $fb->fill(0xFF203040)->setPixel(10, 10, 0xFFFFFFFF);
    expect($fb->getPixel(10, 10))->toBe(0xFFFFFFFF);

    $handler->present()->pollEvents();

    expect($handler->shouldClose())->toBeFalse();

    $handler->close();
    expect($handler->isOpen())->toBeFalse()
        ->and($handler->glfwWindow())->toBeNull();
});

test('OSWindow wraps OpenGLWindowHandler and open works', function () {
    if (! extension_loaded('glfw') || ! extension_loaded('opengl')) {
        $this->markTestSkipped('ext-glfw and ext-opengl are required');
    }

    $window = new OSWindow(new OpenGLWindowHandler('canvas', 80, 60));
    $window->open();

    expect($window->title())->toBe('canvas')
        ->and($window->width())->toBe(80)
        ->and($window->height())->toBe(60)
        ->and($window->formatSpec())->toEqual(OgxFramebuffer::rgbaSpec())
        ->and($window->framebuffer())->toBeInstanceOf(OgxFramebuffer::class)
        ->and($window->framebuffer()->isHeadless())->toBeFalse();

    $window->framebuffer()->fill(0x112233FF);
    $window->present()->pollEvents();
    $window->close();
});

test('WindowManager extend open-gl creates and opens OSWindow', function () {
    if (! extension_loaded('glfw') || ! extension_loaded('opengl')) {
        $this->markTestSkipped('ext-glfw and ext-opengl are required');
    }

    $manager = new WindowManager;
    $manager->extend('open-gl', OpenGLWindowHandler::class);

    $window = $manager->driver('open-gl')
        ->title('mgr')
        ->size(96, 72)
        ->open();

    expect($window)->toBeInstanceOf(OSWindow::class)
        ->and($window->isOpen())->toBeTrue()
        ->and($window->framebuffer()->isHeadless())->toBeFalse();

    $window->close();
});
