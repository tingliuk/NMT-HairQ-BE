<?php

namespace App\Support;

use Random\RandomException;

/**
 * Colour
 *
 * Utility helpers for generating and evaluating colours used in the UI.
 *
 * Responsibilities:
 *  - Generate random hex colours that remain readable with white text.
 *  - Compute WCAG contrast ratio vs white (#FFFFFF).
 *  - Convert between HSL (normalized 0..1) and sRGB, and parse hex colours.
 *
 * All hex colours returned are canonical, uppercase strings in the form "#RRGGBB".
 *
 * @see https://www.w3.org/TR/WCAG21/#contrast-minimum
 */
class Colour
{
    /**
     * Generate a random hex colour that is readable with white text.
     *
     * The generator samples HSL with a bias toward vivid, darker colours
     * (S ≈ 60–90%, L ≈ 25–40%) and enforces a WCAG AA contrast ratio of
     * at least 4.5:1 against white text. Up to 64 attempts are made before
     * falling back to a dark neutral "#1F2937" (very unlikely to be needed).
     *
     * @return string Hex colour "#RRGGBB" (uppercase) suitable for a background with white text.
     */
    public static function randomReadableHex(): string
    {
        for ($i = 0; $i < 64; $i++) {
            try {
                $h = random_int(0, 359);
                $s = random_int(60, 90) / 100;
                $l = random_int(25, 40) / 100;
            } catch (RandomException) {
                $h = mt_rand(0, 359);
                $s = mt_rand(60, 90) / 100;
                $l = mt_rand(25, 40) / 100;
            }

            [$r, $g, $b] = self::hslToRgb($h / 360, $s, $l);
            $hex = sprintf('#%02X%02X%02X', $r, $g, $b);

            if (self::contrastWithWhite($hex) >= 4.5) {
                return $hex;
            }
        }

        // Fallback if extremely unlucky
        return '#1F2937'; // slate-800
    }

    /**
     * Compute the WCAG contrast ratio of a background colour against white text.
     *
     * Uses the WCAG relative luminance formula for sRGB (D65). Because white
     * is the lighter colour, the ratio simplifies to:
     *   (1.0 + 0.05) / (L_background + 0.05)
     *
     * @param  string $hex Background colour, "#RRGGBB" or "RRGGBB" (case-insensitive).
     * @return float       Contrast ratio (e.g., 4.5 means AA for normal text).
     */
    public static function contrastWithWhite(string $hex): float
    {
        [$r, $g, $b] = self::rgbFromHex($hex);
        $Lbg = self::relLuminance($r, $g, $b);

        return (1.0 + 0.05) / ($Lbg + 0.05);
    }

    /**
     * Parse a hex colour string into its sRGB components.
     *
     * @param  string $hex Hex string "#RRGGBB" or "RRGGBB".
     * @return int[]       Array [R, G, B], each 0–255.
     */
    private static function rgbFromHex(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    /**
     * Relative luminance for an sRGB colour per WCAG 2.x.
     *
     * Components are linearized from sRGB using:
     *   v <= 0.03928 ? v/12.92 : ((v+0.055)/1.055)^2.4
     * and luminance is 0.2126R + 0.7152G + 0.0722B.
     *
     * @param  int    $r  Red   (0–255)
     * @param  int    $g  Green (0–255)
     * @param  int    $b  Blue  (0–255)
     * @return float      Relative luminance in [0,1].
     */
    private static function relLuminance(int $r, int $g, int $b): float
    {
        $toLin = function ($v) {
            $v = $v / 255;

            return $v <= 0.03928 ? $v / 12.92 : pow(($v + 0.055) / 1.055, 2.4);
        };
        $R = $toLin($r);
        $G = $toLin($g);
        $B = $toLin($b);

        return 0.2126 * $R + 0.7152 * $G + 0.0722 * $B;
    }

    /**
     * Convert HSL to sRGB.
     *
     * Inputs are normalized to the [0,1] range for hue, saturation, and lightness.
     * The returned sRGB components are integers in the 0–255 range.
     *
     * @param  float $h Hue in [0,1]   (e.g., degrees / 360)
     * @param  float $s Saturation [0,1]
     * @param  float $l Lightness  [0,1]
     * @return int[]    Array [R, G, B] with each component in 0–255.
     */

    private static function hslToRgb(float $h, float $s, float $l): array
    {
        if ($s == 0) {
            $v = (int) round($l * 255);

            return [$v,$v,$v];
        }
        $q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s;
        $p = 2 * $l - $q;
        $to = function ($t) use ($p, $q) {
            if ($t < 0) {
                $t += 1;
            }
            if ($t > 1) {
                $t -= 1;
            }
            if ($t < 1 / 6) {
                return $p + ($q - $p) * 6 * $t;
            }
            if ($t < 1 / 2) {
                return $q;
            }
            if ($t < 2 / 3) {
                return $p + ($q - $p) * (2 / 3 - $t) * 6;
            }

            return $p;
        };
        $r = (int) round($to($h + 1 / 3) * 255);
        $g = (int) round($to($h) * 255);
        $b = (int) round($to($h - 1 / 3) * 255);

        return [$r,$g,$b];
    }
}
