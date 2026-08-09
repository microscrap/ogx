---
type: Trap
title: No GL readback yet
description: "dump/getPixel use a CPU shadow dual-write until ext-opengl exposes glReadPixels."
tags: [trap, opengl, dump]
generated: { by: "cursor-agent/grok-4.5", at: "2026-08-09T03:20:00Z" }
status: draft
---

# Trap

Do not assume `dump()` samples the GPU backbuffer. Shadow tracks logical writes from `setPixel` / `fillRectRaw` / `clear`.
