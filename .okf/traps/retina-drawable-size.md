---
type: Trap
title: Retina drawable size
description: "glViewport/scissor must use glfwGetFramebufferSize pixels, not logical window size."
tags: [trap, retina, macos]
generated: { by: "cursor-agent/grok-4.5", at: "2026-08-09T03:20:00Z" }
status: draft
---

# Trap

`OgxFramebuffer::syncDrawableSize()` maps logical fill rects through content scale. Call it before draws / on present.
