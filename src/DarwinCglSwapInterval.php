<?php

namespace Microscrap\GFX\OGX;

use FFI;
use Microscrap\GFX\OGX\Enums\CglContextParameter;

/**
 * macOS OpenGL: glfwSwapInterval(0) is often ignored; CGL swap interval is the real toggle.
 *
 * Apply only when the interval changes. CGLSetParameter on every present is a GPU
 * sync and drops a 60Hz loop to ~45fps.
 */
final class DarwinCglSwapInterval
{
    private static ?FFI $ffi = null;

    private static bool $unavailable = false;

    private static ?int $lastInterval = null;

    /**
     * 0 = unlocked, 1 = vsync.
     */
    public static function apply(int $interval): void
    {
        $interval = $interval <= 0 ? 0 : 1;

        if (self::$unavailable || self::$lastInterval === $interval || PHP_OS_FAMILY !== 'Darwin' || ! extension_loaded('ffi')) {
            return;
        }

        try {
            $ffi = self::ffi();
            $ctx = $ffi->CGLGetCurrentContext();

            if (is_null($ctx)) {
                return;
            }

            $param = $ffi->new('int');
            $param->cdata = $interval;
            $ffi->CGLSetParameter($ctx, CglContextParameter::SWAP_INTERVAL->value, FFI::addr($param));
            self::$lastInterval = $interval;
        } catch (\Throwable) {
            self::$unavailable = true;
        }
    }

    private static function ffi(): FFI
    {
        return self::$ffi ??= FFI::cdef(
            <<<'C'
typedef struct _CGLContextObject *CGLContextObj;
CGLContextObj CGLGetCurrentContext(void);
int CGLSetParameter(CGLContextObj ctx, int pname, const int *params);
C,
            '/System/Library/Frameworks/OpenGL.framework/OpenGL',
        );
    }
}
