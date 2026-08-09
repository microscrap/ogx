<?php

use Microscrap\GFX\OGX\OpenGLInputHandler;
use Microscrap\GFX\OGX\OpenGLWindowHandler;
use ScrapyardIO\Tubes\HumanInput\EngineInput;
use ScrapyardIO\Tubes\HumanInput\Enums\MouseButton;
use ScrapyardIO\Tubes\Inputs\InputHandler;

test('OpenGLInputHandler extends tubes InputHandler', function () {
    $handler = new OpenGLInputHandler;

    expect($handler)->toBeInstanceOf(InputHandler::class)
        ->and($handler->window())->toBeNull()
        ->and($handler->keyboard())->toBeNull()
        ->and($handler->mouse())->toBeNull()
        ->and($handler->gamePads())->toBe([])
        ->and($handler->gameControllers())->toBe([]);
});

test('OpenGLInputHandler poll without attached window clears device snapshots', function () {
    $handler = new OpenGLInputHandler;
    $handler->poll();

    expect($handler->keyboard())->toBeNull()
        ->and($handler->mouse())->toBeNull()
        ->and($handler->gamePads())->toBe([])
        ->and($handler->gameControllers())->toBe([]);
});

test('OpenGLWindowHandler exposes inputHandler for EngineInput', function () {
    $window = new OpenGLWindowHandler('hi', 64, 48);
    $handler = $window->inputHandler();

    expect($handler)->toBeInstanceOf(OpenGLInputHandler::class)
        ->and($window->inputHandler())->toBe($handler);

    $input = new EngineInput($handler);
    expect($input->handler())->toBe($handler)
        ->and($input->poll())->toBe($input)
        ->and($input->keyboard())->toBeNull()
        ->and($input->mouse())->toBeNull();
});

test('OpenGLWindowHandler pollEvents fans out GLFW Input into device models', function () {
    if (! extension_loaded('glfw') || ! extension_loaded('opengl')) {
        $this->markTestSkipped('ext-glfw and ext-opengl are required');
    }

    $window = new OpenGLWindowHandler('hi-ogx', 80, 60);
    $window->open();

    $handler = $window->inputHandler();
    expect($handler->window())->toBe($window->glfwWindow());

    $window->pollEvents();

    $keyboard = $handler->keyboard();
    $mouse = $handler->mouse();

    expect($keyboard)->not->toBeNull()
        ->and($keyboard->keys())->not->toBeEmpty()
        ->and($keyboard->isDown('escape'))->toBeFalse()
        ->and($mouse)->not->toBeNull()
        ->and($mouse->buttons())->toHaveCount(5)
        ->and($mouse->button(MouseButton::LEFT))->not->toBeNull()
        ->and($mouse->isPressed(MouseButton::LEFT))->toBeFalse()
        ->and($handler->gamePads())->toBeArray()
        ->and($handler->gameControllers())->toBeArray();

    $engine = new EngineInput($handler);
    $engine->poll();

    expect($engine->keyboard())->toBe($handler->keyboard())
        ->and($engine->mouse())->toBe($handler->mouse());

    $window->close();
    expect($handler->window())->toBeNull()
        ->and($handler->keyboard())->toBeNull()
        ->and($handler->mouse())->toBeNull();
});
