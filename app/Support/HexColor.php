<?php

namespace App\Support;

/**
 * "#rrggbb" colors as channels ("107, 14, 27"), for the rgba() fallbacks that older browsers get in place of a
 * color-mix() with transparent (postcss-legacy-fallbacks.js reads them from the "-rgb" twin of a color variable).
 */
final class HexColor
{
    public static function channels(string $hex): string
    {
        return implode(', ', sscanf($hex, '#%02x%02x%02x'));
    }
}
