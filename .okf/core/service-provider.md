---
type: Core
title: OgxServiceProvider
description: "boot registers extendDeferred('open-gl'), WindowFactory::extend('open-gl'), and publish tags for framebuffers + windows."
resource: src/Providers/OgxServiceProvider.php
tags: [core, provider, deferred, window]
generated: { by: "cursor-agent/grok-4.5", at: "2026-08-09T04:20:00Z" }
status: draft
---

# Registration

```php
$this->publishes([/* … */], 'tubes-framebuffers-open-gl');
$this->publishes([/* … */], 'tubes-windows-open-gl');

$framebuffers->extendDeferred(
    'open-gl',
    fn (PendingFramebuffer $p) => OgxFramebuffer::sized(
        $p->widthValue(),
        $p->heightValue(),
        $p->hostFormatValue(),
    ),
);

$windows->extend('open-gl', OpenGLWindowHandler::class);
```

# Related

- [OgxFramebuffer](opengl-framebuffer.md)
- [OpenGLWindowHandler](opengl-window-handler.md)
