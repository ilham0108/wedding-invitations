<?php

namespace App\Support;

/**
 * Room the cover text keeps clear of (cover fields safe_top / safe_bottom / safe_side): the edges where a
 * template's ornaments sit. Top and bottom are % of the screen height, the sides % of the cover width.
 * 0 keeps the design's own padding; invitation.css ("Cover safe area") reads the variables below.
 */
final class CoverSafeArea
{
    public const MAX = 45;

    public const FIELDS = ['safe_top' => 'top', 'safe_bottom' => 'bottom', 'safe_side' => 'side'];

    /**
     * One value as a whole number between 0 and MAX.
     */
    public static function percent(mixed $value): int
    {
        return is_numeric($value) ? (int) round(max(0, min(self::MAX, (float) $value))) : 0;
    }

    /**
     * The CSS variables to set on the cover root, by name; values are plain numbers (the CSS picks the unit,
     * since Mocha Glass measures its sides against its panel, not the screen). Empty when nothing is set.
     *
     * @return array<string, string>
     */
    public static function variables(array $config): array
    {
        $variables = [];

        foreach (self::FIELDS as $field => $edge) {
            $percent = self::percent($config[$field] ?? 0);

            if ($percent > 0) {
                $variables["--inv-cover-safe-{$edge}"] = (string) $percent;
            }
        }

        return $variables;
    }

    /**
     * The data-inv-safe-area attribute (with a leading space), or an empty string.
     */
    public static function attributes(array $config): string
    {
        return self::variables($config) === [] ? '' : ' data-inv-safe-area';
    }

    /**
     * Inline style declarations for the variables, or an empty string.
     */
    public static function style(array $config): string
    {
        return collect(self::variables($config))->map(fn (string $value, string $name): string => "{$name}: {$value};")->implode(' ');
    }
}
