<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Text set along an arc (cover fields title_curve / subtitle_curve), without JavaScript: each letter is a span
 * moved onto a circle and turned to follow it. The arc is worked out from the letter count, so letters are
 * spaced as if equally wide; at the angles offered that reads as a smooth curve for any font.
 * Positive angles arch upward like a rainbow, negative ones sag like a smile.
 */
final class CurvedText
{
    public const MAX_ANGLE = 180;

    /** Average advance of a letter, in em, used to size the circle. */
    private const LETTER_WIDTH = 0.6;

    /**
     * $text escaped, set on an arc of $curve degrees (straight when 0). Screen readers get the text whole;
     * the letters are decoration. invitation.css "Curved text".
     */
    public static function html(mixed $text, mixed $curve): HtmlString
    {
        $text = (string) $text;
        $angle = self::angle($curve);

        if ($angle === 0 || $text === '') {
            return new HtmlString(e($text));
        }

        $layout = self::layout($text, $angle);
        $letters = implode('', array_map(
            fn (array $letter): string => '<span class="inv-curve__letter" style="'.$letter['style'].'">'.e($letter['char']).'</span>',
            $layout['letters'],
        ));
        $room = sprintf('%s: %.3Fem;', $layout['room'] >= 0 ? 'padding-bottom' : 'padding-top', abs($layout['room']));

        return new HtmlString('<span class="inv-curve" style="'.$room.'"><span class="inv-curve__label">'.e($text).'</span>'
            .'<span class="inv-curve__letters" aria-hidden="true">'.$letters.'</span></span>');
    }

    /**
     * The arc's total angle in degrees, or 0 for straight text.
     */
    public static function angle(mixed $value): int
    {
        return is_numeric($value) ? (int) round(max(-self::MAX_ANGLE, min(self::MAX_ANGLE, (float) $value))) : 0;
    }

    /**
     * Each letter with its inline transform, and the room the arc needs below (positive) or above (negative).
     *
     * @return array{letters: array<int, array{char: string, style: string}>, room: float}
     */
    public static function layout(string $text, int $angle): array
    {
        preg_match_all('/\X/u', $text, $matches);
        $graphemes = $matches[0];
        $count = count($graphemes);

        if ($count === 0 || $angle === 0) {
            return ['letters' => array_map(fn (string $char): array => ['char' => $char, 'style' => ''], $graphemes), 'room' => 0.0];
        }

        $half = deg2rad($angle) / 2;
        // Half the text's length on the arc, and the circle that bends it by $angle.
        $radius = ($count * self::LETTER_WIDTH / 2) / abs($half);
        $room = 0.0;
        $letters = [];

        foreach ($graphemes as $index => $char) {
            $t = (($index + 0.5) / $count) * 2 - 1;
            $phi = $t * $half;
            $along = $t * $count * self::LETTER_WIDTH / 2;
            // From the straight baseline to the arc: pulled in a little sideways, dropped (or raised) at the ends.
            $x = $radius * sin(abs($phi)) * ($t < 0 ? -1 : 1) - $along;
            $y = $radius * (1 - cos($phi)) * ($angle > 0 ? 1 : -1);
            $room = $angle > 0 ? max($room, $y) : min($room, $y);

            $letters[] = ['char' => $char, 'style' => sprintf('transform: translate(%.3Fem, %.3Fem) rotate(%.2Fdeg);', $x, $y, rad2deg($phi))];
        }

        return ['letters' => $letters, 'room' => round($room, 3)];
    }
}
