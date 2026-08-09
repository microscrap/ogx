<?php

namespace Microscrap\GFX\OGX;

use ScrapyardIO\Tubes\Contracts\Framebuffers\FramebufferException;

class OgxException extends FramebufferException
{
    public static function glfwInitFailed(string $detail = ''): self
    {
        return new self('glfwInit failed for ogx headless context'.($detail !== '' ? ": {$detail}" : ''));
    }

    public static function windowCreateFailed(string $detail = ''): self
    {
        return new self('glfwCreateWindow failed for ogx'.($detail !== '' ? ": {$detail}" : ''));
    }

    public static function missingWindow(): self
    {
        return new self('OgxFramebuffer has no native GLFW window.');
    }

    public static function extensionMissing(string $ext): self
    {
        return new self("Required PHP extension [{$ext}] is not loaded.");
    }
}
