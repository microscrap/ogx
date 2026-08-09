<?php

namespace Microscrap\GFX\OGX\Providers;

use Fabricate\NutsAndBolts\ServiceProvider;
use Microscrap\GFX\OGX\OgxFramebuffer;
use Microscrap\GFX\OGX\OpenGLWindowHandler;
use ScrapyardIO\Tubes\Contracts\Framebuffers\BufferFactory;
use ScrapyardIO\Tubes\Contracts\Windows\WindowFactory;
use ScrapyardIO\Tubes\Framebuffers\PendingFramebuffer;

class OgxServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->container->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../../config/framebuffers/open-gl.php' => $this->container->configPath('framebuffers/open-gl.php'),
            ], 'tubes-framebuffers-open-gl');

            $this->publishes([
                __DIR__.'/../../config/windows/open-gl.php' => $this->container->configPath('windows/open-gl.php'),
            ], 'tubes-windows-open-gl');
        }

        $this->callAfterResolving('framebuffer', function (BufferFactory $framebuffers): void {
            $framebuffers->extendDeferred(
                'open-gl',
                fn (PendingFramebuffer $pending) => OgxFramebuffer::sized(
                    $pending->widthValue(),
                    $pending->heightValue(),
                    $pending->hostFormatValue(),
                ),
            );
        });

        $this->callAfterResolving('window', function (WindowFactory $windows): void {
            $windows->extend('open-gl', OpenGLWindowHandler::class);
        });
    }
}
