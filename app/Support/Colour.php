<?php

namespace App\Support;

/**
 * Small colour sums for the brand colours, worked out on the server so every browser shows them.
 */
class Colour
{
    /**
     * Blend a hex colour towards another: share 0 keeps the first, 1 gives the second.
     */
    public static function mix(string $hex, string $with, float $share): string
    {
        [$a, $b] = [self::rgb($hex), self::rgb($with)];
        if ($a === null || $b === null) {
            return $hex;
        }
        $share = max(0.0, min(1.0, $share));

        return sprintf('#%02x%02x%02x', ...array_map(fn ($x, $y) => (int) round($x + ($y - $x) * $share), $a, $b));
    }

    /**
     * @return array{0: int, 1: int, 2: int}|null
     */
    private static function rgb(string $hex): ?array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        if (! preg_match('/^[0-9a-f]{6}/i', $hex)) {
            return null;
        }

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }
}
