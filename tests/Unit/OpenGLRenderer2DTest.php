<?php

use Microscrap\GFX\OGX\OgxFramebuffer;
use Microscrap\GFX\OGX\OpenGLRenderer2D;
use ScrapyardIO\Tubes\Contracts\Rendering\DrawingAPI;
use ScrapyardIO\Tubes\Contracts\Rendering\RenderingException;
use ScrapyardIO\Tubes\Rendering\Renderer2D;

beforeEach(function (): void {
    if (! extension_loaded('glfw') || ! extension_loaded('opengl')) {
        $this->markTestSkipped('ext-glfw and ext-opengl are required');
    }
});

function ogxBoundRenderer(int $width = 32, int $height = 24): array
{
    $fb = OgxFramebuffer::sized($width, $height, OgxFramebuffer::rgbaSpec());
    $renderer = new OpenGLRenderer2D;
    $renderer->setFramebuffer($fb);

    return [$renderer, $fb];
}

test('OpenGLRenderer2D implements DrawingAPI and borrows framebuffer', function () {
    [$renderer, $fb] = ogxBoundRenderer();

    expect($renderer)->toBeInstanceOf(Renderer2D::class)
        ->and($renderer)->toBeInstanceOf(DrawingAPI::class)
        ->and($renderer->hasFramebuffer())->toBeTrue()
        ->and($renderer->framebuffer())->toBe($fb);
});

test('drawPixel fill and fillRect write through OgxFramebuffer', function () {
    [$renderer, $fb] = ogxBoundRenderer();

    $renderer->fill(0xFF000000)
        ->drawPixel(2, 3, 0xFFFFFFFF)
        ->fillRect(5, 5, 4, 2, 0xFF00FF00);

    expect($fb->getPixel(2, 3))->toBe(0xFFFFFFFF)
        ->and($fb->getPixel(5, 5))->toBe(0xFF00FF00)
        ->and($fb->getPixel(8, 6))->toBe(0xFF00FF00)
        ->and($fb->getPixel(0, 0))->toBe(0xFF000000);
});

test('drawLine horizontal vertical and diagonal touch endpoints', function () {
    [$renderer, $fb] = ogxBoundRenderer();

    $renderer->fill(0)
        ->drawLine(0, 0, 4, 4, 0xFF333333)
        ->drawHorizontalLine(1, 10, 5, 0xFF111111)
        ->drawVerticalLine(10, 2, 4, 0xFF222222);

    expect($fb->getPixel(0, 0))->toBe(0xFF333333)
        ->and($fb->getPixel(4, 4))->toBe(0xFF333333)
        ->and($fb->getPixel(1, 10))->toBe(0xFF111111)
        ->and($fb->getPixel(5, 10))->toBe(0xFF111111)
        ->and($fb->getPixel(10, 2))->toBe(0xFF222222)
        ->and($fb->getPixel(10, 5))->toBe(0xFF222222);
});

test('drawCircle and fillTriangle leave visible ink', function () {
    [$renderer, $fb] = ogxBoundRenderer(40, 40);

    $renderer->fill(0)
        ->drawCircle(20, 20, 8, 0xFFABCDEF)
        ->fillTriangle(2, 2, 14, 2, 8, 12, 0xFF00AA00);

    expect($fb->getPixel(20, 12))->toBe(0xFFABCDEF)
        ->and($fb->getPixel(8, 4))->toBe(0xFF00AA00);
});

test('draw methods throw when framebuffer unbound', function () {
    $renderer = new OpenGLRenderer2D;

    expect(fn () => $renderer->drawPixel(0, 0, 1))->toThrow(RenderingException::class);
});

test('DrawsText prints classic glyphs into the borrowed OgxFramebuffer', function () {
    [$renderer, $fb] = ogxBoundRenderer(64, 32);

    $renderer->fill(0)
        ->setTextColor(0xFFFFFFFF)
        ->setCursor(0, 0)
        ->print('A');

    $ink = 0;
    for ($y = 0; $y < 8; $y++) {
        for ($x = 0; $x < 6; $x++) {
            if ($fb->getPixel($x, $y) !== 0) {
                $ink++;
            }
        }
    }

    expect($ink)->toBeGreaterThan(0);
});

test('getTextBounds reports classic glyph box for a letter', function () {
    [$renderer] = ogxBoundRenderer(64, 32);

    $bounds = $renderer->getTextBounds('Hi', 0, 0);

    expect($bounds['w'])->toBeGreaterThan(0)
        ->and($bounds['h'])->toBeGreaterThan(0);
});
