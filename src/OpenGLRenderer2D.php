<?php

namespace Microscrap\GFX\OGX;

use ScrapyardIO\Tubes\Contracts\Framebuffers\DeferredFramebuffer;
use ScrapyardIO\Tubes\Contracts\Rendering\ProvisionsHeadlessFramebuffer;
use ScrapyardIO\Tubes\Rendering\Concerns\DrawsText;
use ScrapyardIO\Tubes\Rendering\Renderer2D;

/**
 * OpenGL DrawingAPI — writes into a borrowed {@see Framebuffer} (typically {@see OgxFramebuffer}).
 *
 * Presentation owns the buffer; bind via {@see setFramebuffer()} before drawing.
 * Geometry: Adafruit/phpdafruit scan conversion (no rotation / clip stack).
 * Text: tubes {@see DrawsText} (ClassicFont + custom GFXFont via setFont).
 * PanelIC: {@see provisionHeadlessFramebuffer()} — present flushes to IC FormatSpec.
 */
class OpenGLRenderer2D extends Renderer2D implements ProvisionsHeadlessFramebuffer
{
    use DrawsText;

    public function provisionHeadlessFramebuffer(int $width, int $height): DeferredFramebuffer
    {
        return OgxFramebuffer::sized($width, $height, OgxFramebuffer::rgbaSpec());
    }

    public function drawPixel(int $x, int $y, int $color): static
    {
        $this->framebuffer()->setPixel($x, $y, $color);

        return $this;
    }

    public function drawPixels(array $pixels): static
    {
        foreach ($pixels as [$x, $y, $color]) {
            $this->drawPixel((int) $x, (int) $y, (int) $color);
        }

        return $this;
    }

    public function drawSegment(int $x, int $y, int $width, int $height, int $color): static
    {
        if ($width < 0) {
            $width = -$width;
            $x -= $width - 1;
        }

        if ($height < 0) {
            $height = -$height;
            $y -= $height - 1;
        }

        if (($width < 1) || ($height < 1)) {
            return $this;
        }

        $this->framebuffer()->setSegment($x, $y, $width, $height, $color);

        return $this;
    }

    public function drawLine(int $x0, int $y0, int $x1, int $y1, int $color): static
    {
        if ($x0 === $x1) {
            if ($y0 > $y1) {
                [$y0, $y1] = [$y1, $y0];
            }

            return $this->drawVerticalLine($x0, $y0, ($y1 - $y0) + 1, $color);
        }

        if ($y0 === $y1) {
            if ($x0 > $x1) {
                [$x0, $x1] = [$x1, $x0];
            }

            return $this->drawHorizontalLine($x0, $y0, ($x1 - $x0) + 1, $color);
        }

        return $this->bresenhamLine($x0, $y0, $x1, $y1, $color);
    }

    public function drawHorizontalLine(int $x, int $y, int $w, int $color): static
    {
        return $this->drawSegment($x, $y, $w, 1, $color);
    }

    public function drawVerticalLine(int $x, int $y, int $h, int $color): static
    {
        return $this->drawSegment($x, $y, 1, $h, $color);
    }

    public function drawLines(array $lines): static
    {
        foreach ($lines as [$x0, $y0, $x1, $y1, $color]) {
            $this->drawLine((int) $x0, (int) $y0, (int) $x1, (int) $y1, (int) $color);
        }

        return $this;
    }

    public function drawRect(int $x, int $y, int $w, int $h, int $color): static
    {
        if (($w < 1) || ($h < 1)) {
            return $this;
        }

        $this->drawHorizontalLine($x, $y, $w, $color);
        $this->drawHorizontalLine($x, ($y + $h) - 1, $w, $color);
        $this->drawVerticalLine($x, $y, $h, $color);
        $this->drawVerticalLine(($x + $w) - 1, $y, $h, $color);

        return $this;
    }

    public function drawRoundRect(int $x, int $y, int $w, int $h, int $r, int $color): static
    {
        if (($w < 1) || ($h < 1)) {
            return $this;
        }

        $max_radius = (int) (min($w, $h) / 2);
        if ($r > $max_radius) {
            $r = $max_radius;
        }

        $this->drawHorizontalLine($x + $r, $y, $w - (2 * $r), $color);
        $this->drawHorizontalLine($x + $r, ($y + $h) - 1, $w - (2 * $r), $color);
        $this->drawVerticalLine($x, $y + $r, $h - (2 * $r), $color);
        $this->drawVerticalLine(($x + $w) - 1, $y + $r, $h - (2 * $r), $color);

        $this->drawCircleHelper($x + $r, $y + $r, $r, 0x1, $color);
        $this->drawCircleHelper(($x + $w) - $r - 1, $y + $r, $r, 0x2, $color);
        $this->drawCircleHelper(($x + $w) - $r - 1, ($y + $h) - $r - 1, $r, 0x4, $color);
        $this->drawCircleHelper($x + $r, ($y + $h) - $r - 1, $r, 0x8, $color);

        return $this;
    }

    public function fill(int $color): static
    {
        $this->framebuffer()->fill($color);

        return $this;
    }

    public function fillRect(int $x, int $y, int $w, int $h, int $color): static
    {
        return $this->drawSegment($x, $y, $w, $h, $color);
    }

    public function fillRoundRect(int $x, int $y, int $w, int $h, int $r, int $color): static
    {
        if (($w < 1) || ($h < 1)) {
            return $this;
        }

        $max_radius = (int) (min($w, $h) / 2);
        if ($r > $max_radius) {
            $r = $max_radius;
        }

        $this->fillRect($x + $r, $y, $w - (2 * $r), $h, $color);
        $this->fillCircleHelper(($x + $w) - $r - 1, $y + $r, $r, 0x1, $h - (2 * $r) - 1, $color);
        $this->fillCircleHelper($x + $r, $y + $r, $r, 0x2, $h - (2 * $r) - 1, $color);

        return $this;
    }

    public function fillCircle(int $x0, int $y0, int $r, int $color): static
    {
        if ($r < 0) {
            return $this;
        }

        $draw = function () use ($x0, $y0, $r, $color): void {
            $this->drawVerticalLine($x0, $y0 - $r, (2 * $r) + 1, $color);
            $this->fillCircleHelper($x0, $y0, $r, 0x3, 0, $color);
        };

        $fb = $this->framebuffer();
        if ($fb instanceof OgxFramebuffer) {
            $fb->deferDirty($draw);
        } else {
            $draw();
        }

        return $this;
    }

    public function drawCircle(int $x0, int $y0, int $r, int $color): static
    {
        if ($r < 0) {
            return $this;
        }

        $draw = function () use ($x0, $y0, $r, $color): void {
            $f = 1 - $r;
            $ddf_x = 1;
            $ddf_y = -2 * $r;
            $x = 0;
            $y = $r;

            $this->drawPixel($x0, $y0 + $r, $color)
                ->drawPixel($x0, $y0 - $r, $color)
                ->drawPixel($x0 + $r, $y0, $color)
                ->drawPixel($x0 - $r, $y0, $color);

            while ($x < $y) {
                if ($f >= 0) {
                    $y--;
                    $ddf_y += 2;
                    $f += $ddf_y;
                }
                $x++;
                $ddf_x += 2;
                $f += $ddf_x;

                $this->drawPixel($x0 + $x, $y0 + $y, $color)
                    ->drawPixel($x0 - $x, $y0 + $y, $color)
                    ->drawPixel($x0 + $x, $y0 - $y, $color)
                    ->drawPixel($x0 - $x, $y0 - $y, $color)
                    ->drawPixel($x0 + $y, $y0 + $x, $color)
                    ->drawPixel($x0 - $y, $y0 + $x, $color)
                    ->drawPixel($x0 + $y, $y0 - $x, $color)
                    ->drawPixel($x0 - $y, $y0 - $x, $color);
            }
        };

        $fb = $this->framebuffer();
        if ($fb instanceof OgxFramebuffer) {
            $fb->deferDirty($draw);
        } else {
            $draw();
        }

        return $this;
    }

    public function drawEllipse(int $x0, int $y0, int $rw, int $rh, int $color): static
    {
        if (($rw < 0) || ($rh < 0)) {
            return $this;
        }

        $x = 0;
        $y = $rh;
        $rw2 = $rw * $rw;
        $rh2 = $rh * $rh;
        $two_rw2 = 2 * $rw2;
        $two_rh2 = 2 * $rh2;
        $decision = $rh2 - ($rw2 * $rh) + ($rw2 / 4);

        while (($two_rh2 * $x) < ($two_rw2 * $y)) {
            $this->drawPixel($x0 + $x, $y0 + $y, $color)
                ->drawPixel($x0 - $x, $y0 + $y, $color)
                ->drawPixel($x0 + $x, $y0 - $y, $color)
                ->drawPixel($x0 - $x, $y0 - $y, $color);
            $x++;
            if ($decision < 0) {
                $decision += $rh2 + ($two_rh2 * $x);
            } else {
                $decision += $rh2 + ($two_rh2 * $x) - ($two_rw2 * $y);
                $y--;
            }
        }

        $decision = (($rh2 * ((2 * $x) + 1) * ((2 * $x) + 1)) >> 2)
            + ($rw2 * ($y - 1) * ($y - 1))
            - ($rw2 * $rh2);

        while ($y >= 0) {
            $this->drawPixel($x0 + $x, $y0 + $y, $color)
                ->drawPixel($x0 - $x, $y0 + $y, $color)
                ->drawPixel($x0 + $x, $y0 - $y, $color)
                ->drawPixel($x0 - $x, $y0 - $y, $color);
            $y--;
            if ($decision > 0) {
                $decision += $rw2 - ($two_rw2 * $y);
            } else {
                $decision += $rw2 + ($two_rh2 * $x) - ($two_rw2 * $y);
                $x++;
            }
        }

        return $this;
    }

    public function fillEllipse(int $x0, int $y0, int $rw, int $rh, int $color): static
    {
        if (($rw < 0) || ($rh < 0)) {
            return $this;
        }

        $x = 0;
        $y = $rh;
        $rw2 = $rw * $rw;
        $rh2 = $rh * $rh;
        $two_rw2 = 2 * $rw2;
        $two_rh2 = 2 * $rh2;
        $decision = $rh2 - ($rw2 * $rh) + ($rw2 / 4);

        while (($two_rh2 * $x) < ($two_rw2 * $y)) {
            $x++;
            if ($decision < 0) {
                $decision += $rh2 + ($two_rh2 * $x);
            } else {
                $decision += $rh2 + ($two_rh2 * $x) - ($two_rw2 * $y);
                $this->drawHorizontalLine($x0 - ($x - 1), $y0 + $y, (2 * ($x - 1)) + 1, $color);
                $this->drawHorizontalLine($x0 - ($x - 1), $y0 - $y, (2 * ($x - 1)) + 1, $color);
                $y--;
            }
        }

        $decision = (($rh2 * ((2 * $x) + 1) * ((2 * $x) + 1)) >> 2)
            + ($rw2 * ($y - 1) * ($y - 1))
            - ($rw2 * $rh2);

        while ($y >= 0) {
            $this->drawHorizontalLine($x0 - $x, $y0 + $y, (2 * $x) + 1, $color);
            $this->drawHorizontalLine($x0 - $x, $y0 - $y, (2 * $x) + 1, $color);

            $y--;
            if ($decision > 0) {
                $decision += $rw2 - ($two_rw2 * $y);
            } else {
                $decision += $rw2 + ($two_rh2 * $x) - ($two_rw2 * $y);
                $x++;
            }
        }

        return $this;
    }

    public function drawTriangle(int $x0, int $y0, int $x1, int $y1, int $x2, int $y2, int $color): static
    {
        return $this->drawLine($x0, $y0, $x1, $y1, $color)
            ->drawLine($x1, $y1, $x2, $y2, $color)
            ->drawLine($x2, $y2, $x0, $y0, $color);
    }

    public function fillTriangle(int $x0, int $y0, int $x1, int $y1, int $x2, int $y2, int $color): static
    {
        if ($y0 > $y1) {
            [$y0, $y1] = [$y1, $y0];
            [$x0, $x1] = [$x1, $x0];
        }

        if ($y1 > $y2) {
            [$y2, $y1] = [$y1, $y2];
            [$x2, $x1] = [$x1, $x2];
        }

        if ($y0 > $y1) {
            [$y0, $y1] = [$y1, $y0];
            [$x0, $x1] = [$x1, $x0];
        }

        if ($y0 === $y2) {
            $a = $b = $x0;
            $a = min($a, $x1, $x2);
            $b = max($b, $x1, $x2);
            $width = $b - $a + 1;
            if ($width > 0) {
                $this->drawHorizontalLine($a, $y0, $width, $color);
            }

            return $this;
        }

        $dx01 = $x1 - $x0;
        $dy01 = $y1 - $y0;
        $dx02 = $x2 - $x0;
        $dy02 = $y2 - $y0;
        $dx12 = $x2 - $x1;
        $dy12 = $y2 - $y1;
        $sa = 0;
        $sb = 0;
        $last = ($y1 === $y2) ? $y1 : ($y1 - 1);

        for ($y = $y0; $y <= $last; $y++) {
            $a = (int) ($x0 + ($sa / $dy01));
            $b = (int) ($x0 + ($sb / $dy02));
            $sa += $dx01;
            $sb += $dx02;
            if ($a > $b) {
                [$a, $b] = [$b, $a];
            }
            $width = $b - $a + 1;
            if ($width > 0) {
                $this->drawHorizontalLine($a, $y, $width, $color);
            }
        }

        $sa = $dx12 * ($y - $y1);
        $sb = $dx02 * ($y - $y0);
        for (; $y <= $y2; $y++) {
            $a = (int) ($x1 + ($sa / $dy12));
            $b = (int) ($x0 + ($sb / $dy02));
            $sa += $dx12;
            $sb += $dx02;
            if ($a > $b) {
                [$a, $b] = [$b, $a];
            }
            $width = $b - $a + 1;
            if ($width > 0) {
                $this->drawHorizontalLine($a, $y, $width, $color);
            }
        }

        return $this;
    }

    protected function bresenhamLine(int $x0, int $y0, int $x1, int $y1, int $color): static
    {
        $steep = abs($y1 - $y0) > abs($x1 - $x0);
        if ($steep) {
            [$x0, $y0] = [$y0, $x0];
            [$x1, $y1] = [$y1, $x1];
        }

        if ($x0 > $x1) {
            [$x0, $x1] = [$x1, $x0];
            [$y0, $y1] = [$y1, $y0];
        }

        $dx = $x1 - $x0;
        $dy = abs($y1 - $y0);
        $err = intdiv($dx, 2);
        $y_step = ($y0 < $y1) ? 1 : -1;

        while ($x0 <= $x1) {
            if ($steep) {
                $this->drawPixel($y0, $x0, $color);
            } else {
                $this->drawPixel($x0, $y0, $color);
            }
            $err -= $dy;
            if ($err < 0) {
                $y0 += $y_step;
                $err += $dx;
            }
            $x0++;
        }

        return $this;
    }

    protected function drawCircleHelper(int $x0, int $y0, int $r, int $corner_name, int $color): void
    {
        $f = 1 - $r;
        $ddf_x = 1;
        $ddf_y = -2 * $r;
        $x = 0;
        $y = $r;

        while ($x < $y) {
            if ($f >= 0) {
                $y--;
                $ddf_y += 2;
                $f += $ddf_y;
            }
            $x++;
            $ddf_x += 2;
            $f += $ddf_x;

            if ($corner_name & 0x4) {
                $this->drawPixel($x0 + $x, $y0 + $y, $color);
                $this->drawPixel($x0 + $y, $y0 + $x, $color);
            }
            if ($corner_name & 0x2) {
                $this->drawPixel($x0 + $x, $y0 - $y, $color);
                $this->drawPixel($x0 + $y, $y0 - $x, $color);
            }
            if ($corner_name & 0x8) {
                $this->drawPixel($x0 - $y, $y0 + $x, $color);
                $this->drawPixel($x0 - $x, $y0 + $y, $color);
            }
            if ($corner_name & 0x1) {
                $this->drawPixel($x0 - $y, $y0 - $x, $color);
                $this->drawPixel($x0 - $x, $y0 - $y, $color);
            }
        }
    }

    protected function fillCircleHelper(int $x0, int $y0, int $r, int $corners, int $delta, int $color): void
    {
        $f = 1 - $r;
        $ddf_x = 1;
        $ddf_y = -2 * $r;
        $x = 0;
        $y = $r;
        $px = $x;
        $py = $y;
        $delta++;

        while ($x < $y) {
            if ($f >= 0) {
                $y--;
                $ddf_y += 2;
                $f += $ddf_y;
            }
            $x++;
            $ddf_x += 2;
            $f += $ddf_x;

            if ($x < ($y + 1)) {
                if ($corners & 0x1) {
                    $this->drawVerticalLine($x0 + $x, $y0 - $y, (2 * $y) + $delta, $color);
                }
                if ($corners & 0x2) {
                    $this->drawVerticalLine($x0 - $x, $y0 - $y, (2 * $y) + $delta, $color);
                }
            }

            if ($y !== $py) {
                if ($corners & 0x1) {
                    $this->drawVerticalLine($x0 + $py, $y0 - $px, (2 * $px) + $delta, $color);
                }
                if ($corners & 0x2) {
                    $this->drawVerticalLine($x0 - $py, $y0 - $px, (2 * $px) + $delta, $color);
                }
                $py = $y;
            }
            $px = $x;
        }
    }
}
