<?php

namespace Microscrap\GFX\OGX;

use Microscrap\Bindings\GLFW\DataObjects\GlfwWindow;
use Microscrap\Bindings\GLFW\Enums\Action;
use Microscrap\Bindings\GLFW\Enums\GamepadButton as GlfwGamepadButton;
use Microscrap\Bindings\GLFW\Enums\Joystick;
use Microscrap\Bindings\GLFW\Enums\Key;
use Microscrap\Bindings\GLFW\Enums\MouseButton as GlfwMouseButton;
use Microscrap\Bindings\GLFW\Input;
use Microscrap\GFX\OGX\Enums\GlfwAxisIndex;
use ScrapyardIO\Tubes\HumanInput\AnalogButton;
use ScrapyardIO\Tubes\HumanInput\AnalogStick;
use ScrapyardIO\Tubes\HumanInput\DigitalButton;
use ScrapyardIO\Tubes\HumanInput\Enums\MouseButton;
use ScrapyardIO\Tubes\HumanInput\GameController;
use ScrapyardIO\Tubes\HumanInput\GamePad;
use ScrapyardIO\Tubes\HumanInput\Keyboard;
use ScrapyardIO\Tubes\HumanInput\Mouse;
use ScrapyardIO\Tubes\Inputs\InputHandler;

/**
 * OpenGL / GLFW human-input driver (tubes {@see InputHandler}).
 *
 * Samples {@see Input} state after the window pump. Does **not** call
 * {@see \Microscrap\Bindings\GLFW\Window::pollEvents()} — that stays on
 * {@see OpenGLWindowHandler::pollNative()}.
 */
class OpenGLInputHandler extends InputHandler
{
    protected ?GlfwWindow $window = null;

    protected float $wheel_accumulator = 0.0;

    protected bool $scroll_callback_installed = false;

    public function attach(GlfwWindow $window): static
    {
        $this->detach();

        $this->window = $window;
        $this->installScrollCallback();

        return $this;
    }

    public function detach(): static
    {
        if (! is_null($this->window) && $this->scroll_callback_installed) {
            Input::setScrollCallback($this->window, null);
        }

        $this->window = null;
        $this->scroll_callback_installed = false;
        $this->wheel_accumulator = 0.0;
        $this->keyboard = null;
        $this->mouse = null;
        $this->game_pads = [];
        $this->game_controllers = [];

        return $this;
    }

    public function window(): ?GlfwWindow
    {
        return $this->window;
    }

    public function poll(): static
    {
        if (is_null($this->window)) {
            $this->keyboard = null;
            $this->mouse = null;
            $this->game_pads = [];
            $this->game_controllers = [];

            return $this;
        }

        $this->keyboard = $this->sampleKeyboard($this->window);
        $this->mouse = $this->sampleMouse($this->window);
        [$this->game_pads, $this->game_controllers] = $this->sampleJoysticks();

        return $this;
    }

    protected function installScrollCallback(): void
    {
        if (is_null($this->window)) {
            return;
        }

        Input::setScrollCallback($this->window, function (mixed $_window, float $_xoff, float $yoff): void {
            $this->wheel_accumulator += $yoff;
        });

        $this->scroll_callback_installed = true;
    }

    protected function sampleKeyboard(GlfwWindow $window): Keyboard
    {
        $keys = [];
        $seen = [];

        foreach (Key::cases() as $key) {
            // Skip UNKNOWN + LAST (LAST aliases MENU — duplicate backed values throw on ->value).
            if (in_array($key->name, ['GLFW_KEY_UNKNOWN', 'GLFW_KEY_LAST'], true)) {
                continue;
            }

            $value = $key->value;
            if (isset($seen[$value])) {
                continue;
            }

            $seen[$value] = true;
            $name = $this->controlName($key->name, 'GLFW_KEY_');
            $keys[$name] = Input::getKey($window, $value) === Action::GLFW_PRESS->value;
        }

        return new Keyboard($keys);
    }

    protected function sampleMouse(GlfwWindow $window): Mouse
    {
        $pos = Input::getCursorPos($window);
        $x = (float) ($pos['xpos'] ?? $pos['x'] ?? $pos[0] ?? 0.0);
        $y = (float) ($pos['ypos'] ?? $pos['y'] ?? $pos[1] ?? 0.0);

        $buttons = [];
        foreach ($this->mouseButtonMap() as $glfw_value => $tubes_button) {
            $pressed = Input::getMouseButton($window, $glfw_value) === Action::GLFW_PRESS->value;
            $buttons[] = new DigitalButton($tubes_button->value, $pressed);
        }

        $wheel = $this->wheel_accumulator;
        $this->wheel_accumulator = 0.0;

        return new Mouse($x, $y, $buttons, $wheel);
    }

    /**
     * @return array{0: list<GamePad>, 1: list<GameController>}
     */
    protected function sampleJoysticks(): array
    {
        $pads = [];
        $controllers = [];

        foreach (Joystick::cases() as $joystick) {
            // LAST aliases JOYSTICK_16 — skip by case name to avoid duplicate-value errors.
            if ($joystick->name === 'GLFW_JOYSTICK_LAST') {
                continue;
            }

            $jid = $joystick->value;
            if (! Input::joystickPresent($jid)) {
                continue;
            }

            if (Input::joystickIsGamepad($jid)) {
                $controller = $this->sampleGamepad($jid);
                if (! is_null($controller)) {
                    $controllers[] = $controller;
                }

                continue;
            }

            $pads[] = $this->sampleRawJoystickPad($jid);
        }

        return [$pads, $controllers];
    }

    protected function sampleGamepad(int $jid): ?GameController
    {
        $state = Input::getGamepadState($jid);
        if ($state === [] || ! isset($state['buttons'], $state['axes'])) {
            return null;
        }

        /** @var list<int> $buttons */
        $buttons = array_values($state['buttons']);
        /** @var list<float> $axes */
        $axes = array_values($state['axes']);

        $controls = [];
        $seen_buttons = [];
        $alias_button_names = [
            'GLFW_GAMEPAD_BUTTON_LAST',
            'GLFW_GAMEPAD_BUTTON_CROSS',
            'GLFW_GAMEPAD_BUTTON_CIRCLE',
            'GLFW_GAMEPAD_BUTTON_SQUARE',
            'GLFW_GAMEPAD_BUTTON_TRIANGLE',
        ];

        foreach (GlfwGamepadButton::cases() as $button) {
            if (in_array($button->name, $alias_button_names, true)) {
                continue;
            }

            $index = $button->value;
            if (isset($seen_buttons[$index])) {
                continue;
            }

            $seen_buttons[$index] = true;
            $pressed = (($buttons[$index] ?? Action::GLFW_RELEASE->value) === Action::GLFW_PRESS->value);
            $controls[] = new DigitalButton(
                $this->controlName($button->name, 'GLFW_GAMEPAD_BUTTON_'),
                $pressed,
            );
        }

        $left_x = $this->clampAxis((float) ($axes[GlfwAxisIndex::LEFT_X->value] ?? 0.0));
        $left_y = $this->clampAxis((float) ($axes[GlfwAxisIndex::LEFT_Y->value] ?? 0.0));
        $right_x = $this->clampAxis((float) ($axes[GlfwAxisIndex::RIGHT_X->value] ?? 0.0));
        $right_y = $this->clampAxis((float) ($axes[GlfwAxisIndex::RIGHT_Y->value] ?? 0.0));

        $controls[] = new AnalogStick('left', $left_x, $left_y);
        $controls[] = new AnalogStick('right', $right_x, $right_y);

        $controls[] = new AnalogButton(
            'left_trigger',
            $this->normalizeTrigger((float) ($axes[GlfwAxisIndex::LEFT_TRIGGER->value] ?? -1.0)),
        );
        $controls[] = new AnalogButton(
            'right_trigger',
            $this->normalizeTrigger((float) ($axes[GlfwAxisIndex::RIGHT_TRIGGER->value] ?? -1.0)),
        );

        $name = Input::getGamepadName($jid);
        if ($name === '') {
            $name = Input::getJoystickName($jid);
        }
        if ($name === '') {
            $name = "gamepad-{$jid}";
        }

        return new GameController($name, $controls);
    }

    protected function sampleRawJoystickPad(int $jid): GamePad
    {
        $raw_buttons = Input::getJoystickButtons($jid);
        $controls = [];

        foreach (array_values($raw_buttons) as $index => $state) {
            $controls[] = new DigitalButton(
                "button-{$index}",
                ((int) $state) === Action::GLFW_PRESS->value,
            );
        }

        $name = Input::getJoystickName($jid);
        if ($name === '') {
            $name = "joystick-{$jid}";
        }

        return new GamePad($name, $controls);
    }

    /**
     * @return array<int, MouseButton>
     */
    protected function mouseButtonMap(): array
    {
        // microscrap/glfw MouseButton has alias cases (LEFT=BUTTON_1, LAST=BUTTON_8). Named
        // Enum::CASE->value fatals on PHP 8.4; read unique cases via cases() instead.
        $map = [];
        $tubes_by_index = [
            'GLFW_MOUSE_BUTTON_1' => MouseButton::LEFT,
            'GLFW_MOUSE_BUTTON_2' => MouseButton::RIGHT,
            'GLFW_MOUSE_BUTTON_3' => MouseButton::MIDDLE,
            'GLFW_MOUSE_BUTTON_4' => MouseButton::X1,
            'GLFW_MOUSE_BUTTON_5' => MouseButton::X2,
        ];

        foreach (GlfwMouseButton::cases() as $button) {
            if (! isset($tubes_by_index[$button->name])) {
                continue;
            }

            $map[$button->value] = $tubes_by_index[$button->name];
        }

        return $map;
    }

    protected function controlName(string $case_name, string $prefix): string
    {
        $stripped = str_starts_with($case_name, $prefix)
            ? substr($case_name, strlen($prefix))
            : $case_name;

        return strtolower($stripped);
    }

    protected function clampAxis(float $value): float
    {
        if ($value < -1.0) {
            return -1.0;
        }

        if ($value > 1.0) {
            return 1.0;
        }

        return $value;
    }

    /**
     * GLFW gamepad triggers rest at -1.0 and press toward 1.0 → normalize to 0..1.
     */
    protected function normalizeTrigger(float $value): float
    {
        $normalized = ($value + 1.0) / 2.0;

        if ($normalized < 0.0) {
            return 0.0;
        }

        if ($normalized > 1.0) {
            return 1.0;
        }

        return $normalized;
    }
}
