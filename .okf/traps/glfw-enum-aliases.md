---
type: Trap
title: GLFW binding enum aliases vs PHP 8.4
description: "microscrap/glfw backed enums with LAST/LEFT aliases — named Enum::CASE->value fatals; iterate cases() or use local unique enums."
tags: [trap, glfw, enum, php84, human-input]
generated: { by: "cursor-agent/grok-4.5", at: "2026-08-09T07:05:00Z" }
status: draft
---

# Trap

`microscrap/glfw` enums mirror glfw3.h aliases (`GLFW_KEY_LAST` = `MENU`, `MOUSE_BUTTON_LEFT` = `BUTTON_1`, `GAMEPAD_AXIS_LAST` = `RIGHT_TRIGGER`, …).

On **PHP 8.4**, `SomeEnum::SOME_CASE->value` throws `Error: Duplicate value in enum …` when the enum defines any alias pair — even for the first unique case.

# Safe patterns (ogx)

- Iterate `Enum::cases()` and skip alias case **names** (`*_LAST`, PlayStation button aliases, …) before reading `$case->value`.
- Prefer a package-local unique backed enum when named access is required — e.g. `Enums\GlfwAxisIndex`.
- Do not add PHP class constants as a workaround.

# Related

- [OpenGLInputHandler](../core/opengl-input-handler.md)
