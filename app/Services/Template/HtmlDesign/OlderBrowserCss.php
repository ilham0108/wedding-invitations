<?php

namespace App\Services\Template\HtmlDesign;

use App\Support\HexColor;

/**
 * Adds what older phone browsers (Chromium 84 and up, iOS 14.5 and up) need to an uploaded design's rules, which do
 * not go through the build. Same approach as postcss-legacy-fallbacks.js: the rule keeps a plain value, and the newer
 * one moves to an @supports block right after it. What has no plain form is named in $ignored.
 */
final class OlderBrowserCss
{
    private const VIEWPORT = ['/(?<=\d)[sdl](vh|vw|vmin|vmax)\b/i', '(height: 1svh)'];

    private const MIX = '(color: color-mix(in srgb, red 50%, blue))';

    private const TRANSFORM = '(translate: 0)';

    /** Container units and the nearest viewport unit. */
    private const CONTAINER_UNITS = ['cqw' => 'vw', 'cqi' => 'vw', 'cqh' => 'vh', 'cqb' => 'vh', 'cqmin' => 'vmin', 'cqmax' => 'vmax'];

    /** Theme colors that also come as channels, "--inv-text-rgb" (ThemeResolver::cssVariables). */
    private const CHANNELS = ['--inv-primary', '--inv-on-primary', '--inv-secondary', '--inv-accent-text', '--inv-bg', '--inv-surface', '--inv-text'];

    private const SIDES = [
        'inset' => ['top', 'right', 'bottom', 'left'],
        'inset-inline' => ['left', 'right'],
        'inset-block' => ['top', 'bottom'],
        'margin-inline' => ['margin-inline-start', 'margin-inline-end'],
        'margin-block' => ['margin-block-start', 'margin-block-end'],
        'padding-inline' => ['padding-inline-start', 'padding-inline-end'],
        'padding-block' => ['padding-block-start', 'padding-block-end'],
    ];

    /** One of these makes an older browser drop the whole rule, the other selectors in its list included. */
    private const NEWER_SELECTORS = '/:(?:is|where|has)\(|:focus-visible\b|:not\([^()]*,/i';

    private const NEWER_COLORS = '/\b(oklch|oklab|lch|lab|hwb|light-dark|color)\(/i';

    private const NESTED = '\((?:[^()]++|(?R))*+\)';

    /** @var array<string, true> */
    public array $ignored = [];

    /** @var array<string, string> The design's own variables that always hold the same "#rrggbb" color. */
    private array $colors = [];

    public function __construct(string $css)
    {
        preg_match_all('/(?<![\w-])(--[\w-]+)\s*:\s*([^;{}]+)/', $css, $matches, PREG_SET_ORDER);

        foreach (collect($matches)->groupBy(1) as $name => $values) {
            $hex = $values->map(fn (array $match): ?string => $this->hex($match[2]))->unique();

            if ($hex->count() === 1 && $hex->first() !== null && ! str_starts_with($name, '--inv-')) {
                $this->colors[$name] = $hex->first();
            }
        }
    }

    /**
     * Whether an inline style needs a newer browser; it has no room for an @supports block.
     */
    public static function isNewer(string $style): bool
    {
        return preg_match('/\d(?:[sdl]v|cq)(?:[hwib]|min|max)\b|color-mix\(|(?<![\w-])(?:translate|rotate|scale|inset(?:-\w+)?)\s*:/i', $style) === 1
            || preg_match(self::NEWER_COLORS, $style) === 1;
    }

    public function rule(string $selectors, string $body): string
    {
        if (str_contains(strtolower($selectors), ':has(')) {
            $this->ignored[':has()'] = true;
        }

        ['plain' => $plain, 'newer' => $newer, 'transform' => $transform] = $this->body($body);
        $css = $this->write($selectors, $plain);

        foreach ($newer as $feature => $declarations) {
            $css .= "@supports {$feature}{".$this->write($selectors, $declarations).'}';
        }

        if ($transform !== null) {
            $css .= '@supports not '.self::TRANSFORM.'{'.$this->write($selectors, $transform).'}';
        }

        return $css;
    }

    /**
     * "(width <= 500px)", which browsers before Chrome 104 and iOS 16.4 drop with everything inside, as "(max-width: 500px)".
     */
    public function media(string $prelude): string
    {
        $number = '(\d*\.?\d+)(px|r?em)';
        $bound = function (string $axis, string $operator, string $value, string $unit): string {
            // A strict "<" or ">" stays just beside the value.
            $step = str_contains($operator, '=') ? 0 : ($unit === 'px' ? 0.02 : 0.001);
            $isMax = $operator[0] === '<';

            return '('.($isMax ? 'max' : 'min')."-{$axis}: ".((float) $value + ($isMax ? -$step : $step)).$unit.')';
        };
        $flip = ['<' => '>', '>' => '<', '<=' => '>=', '>=' => '<='];

        $prelude = (string) preg_replace_callback("/\(\s*{$number}\s*([<>]=?)\s*(width|height)\s*([<>]=?)\s*{$number}\s*\)/i", fn (array $m): string => $bound(strtolower($m[4]), $flip[$m[3]], $m[1], $m[2]).' and '.$bound(strtolower($m[4]), $m[5], $m[6], $m[7]), $prelude);
        $prelude = (string) preg_replace_callback("/\(\s*(width|height)\s*([<>]=?)\s*{$number}\s*\)/i", fn (array $m): string => $bound(strtolower($m[1]), $m[2], $m[3], $m[4]), $prelude);
        $prelude = (string) preg_replace_callback("/\(\s*{$number}\s*([<>]=?)\s*(width|height)\s*\)/i", fn (array $m): string => $bound(strtolower($m[4]), $flip[$m[3]], $m[1], $m[2]), $prelude);

        if (preg_match('/[<>]/', $prelude) === 1) {
            $this->ignored[$prelude] = true;
        }

        return $prelude;
    }

    /**
     * The animation with plain values, then the original under the same name for browsers that know everything in it.
     */
    public function keyframes(string $prelude, string $frames): string
    {
        $features = [];
        $plain = (string) preg_replace_callback('/([^{}]+)\{([^{}]*)\}/', function (array $match) use (&$features): string {
            ['plain' => $body, 'newer' => $newer, 'transform' => $transform] = $this->body($match[2]);

            if ($transform !== null) {
                $features[] = self::TRANSFORM;
                $body = implode(';', array_filter($this->declarations($body), fn (string $declaration): bool => preg_match('/^(translate|rotate|scale|transform)\s*:/i', $declaration) !== 1)).';'.$transform;
            }

            array_push($features, ...array_keys($newer));

            return $match[1].'{'.$body.'}';
        }, $frames);

        return $features === []
            ? $prelude.'{'.$plain.'}'
            : $prelude.'{'.$plain.'}@supports '.implode(' and ', array_unique($features)).'{'.$prelude.'{'.$frames.'}}';
    }

    private function write(string $selectors, string $body): string
    {
        $parts = preg_split('/,(?![^(]*\))/', $selectors) ?: [];
        [$newer, $known] = collect($parts)->partition(fn (string $selector): bool => preg_match(self::NEWER_SELECTORS, $selector) === 1);

        if ($newer->isEmpty() || $known->isEmpty()) {
            return $selectors.'{'.$body.'}';
        }

        return $known->implode(',').'{'.$body.'}'.$newer->map(fn (string $selector): string => $selector.'{'.$body.'}')->implode('');
    }

    /**
     * @return array{plain: string, newer: array<string, string>, transform: ?string} "newer" is keyed by the @supports test.
     */
    private function body(string $body): array
    {
        $plain = [];
        $newer = [];
        $written = [];
        $functions = [];
        $transform = '';
        $important = '';
        $isChanged = false;

        foreach ($this->declarations($body) as $declaration) {
            [$property, $value] = array_map('trim', [...explode(':', $declaration, 2), '']);
            $property = str_starts_with($property, '--') ? $property : strtolower($property);

            if (isset(self::SIDES[$property])) {
                array_push($plain, ...$this->sides($property, $value));
                $isChanged = true;

                continue;
            }

            if (in_array($property, ['translate', 'rotate', 'scale'], true)) {
                $functions[$property] = $this->transformFunction($property, $value);
                $important = str_contains($value, '!important') ? ' !important' : $important;
            } elseif ($property === 'transform') {
                $transform = trim(str_replace('!important', '', $value));
            }

            [$older, $features] = $this->plainValue($property, $value);

            if ($features === []) {
                if (preg_match(self::NEWER_COLORS, $value, $match) === 1 && ! isset($written[$property])) {
                    $this->ignored[strtolower($match[1]).'()'] = true;
                } else {
                    $written[$property] = true;
                }

                $plain[] = $declaration;

                continue;
            }

            $isChanged = true;
            $test = implode(' and ', $features);
            $newer[$test] = ($newer[$test] ?? '')."{$property}: {$value};";

            // The designer's own plain value, written before this one, is better than a worked out one.
            if (! isset($written[$property])) {
                $plain[] = "{$property}: {$older}";
            }
        }

        $functions = array_filter([$functions['translate'] ?? null, $functions['rotate'] ?? null, $functions['scale'] ?? null]);

        return [
            'plain' => $isChanged ? implode(';', $plain).';' : $body,
            'newer' => $newer,
            'transform' => $functions === [] ? null : 'transform: '.implode(' ', [...$functions, ...($transform === '' || $transform === 'none' ? [] : [$transform])]).$important.';',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function declarations(string $body): array
    {
        return array_values(array_filter(array_map('trim', $this->split($body, ';'))));
    }

    /**
     * Splits outside quotes and brackets.
     *
     * @return array<int, string>
     */
    private function split(string $value, string $separator): array
    {
        $parts = [''];
        $depth = 0;
        $quote = null;

        foreach (str_split($value) as $index => $char) {
            if ($quote !== null) {
                $quote = $char === $quote && ($value[$index - 1] ?? '') !== '\\' ? null : $quote;
            } elseif ($char === '"' || $char === "'") {
                $quote = $char;
            } elseif ($char === '(') {
                $depth++;
            } elseif ($char === ')') {
                $depth--;
            } elseif ($char === $separator && $depth === 0) {
                $parts[] = '';

                continue;
            }

            $parts[array_key_last($parts)] .= $char;
        }

        return $parts;
    }

    /**
     * @return array<int, string> The parts of "0 calc(1rem + 2px)", without "!important".
     */
    private function words(string $value): array
    {
        $value = (string) preg_replace('/\s+/', ' ', trim(str_replace('!important', '', $value)));

        return array_values(array_filter($this->split($value, ' '), fn (string $word): bool => $word !== ''));
    }

    /**
     * @return array<int, string>
     */
    private function sides(string $property, string $value): array
    {
        $words = $this->words($value);
        $important = str_contains($value, '!important') ? ' !important' : '';
        // Missing sides follow the opposite one, as in "margin: 1rem 2rem".
        $values = [$words[0] ?? '0', $words[1] ?? $words[0] ?? '0', $words[2] ?? $words[0] ?? '0', $words[3] ?? $words[1] ?? $words[0] ?? '0'];
        $declarations = [];

        foreach (self::SIDES[$property] as $index => $side) {
            [$older, $features] = $this->plainValue($side, $values[$index]);

            $declarations[] = "{$side}: {$older}{$important}";

            // No "var()" in it: an older browser keeps the line above and drops this one.
            if ($features !== [] && ! str_contains($values[$index], 'var(')) {
                $declarations[] = "{$side}: {$values[$index]}{$important}";
            }
        }

        return $declarations;
    }

    private function transformFunction(string $property, string $value): ?string
    {
        $words = array_map(fn (string $word): string => $this->plainValue('transform', $word)[0], $this->words($value));

        if ($words === [] || $words === ['none']) {
            return null;
        }

        return match (true) {
            $property === 'rotate' && count($words) === 2 => 'rotate'.strtoupper($words[0])."({$words[1]})",
            $property === 'rotate' && count($words) === 4 => 'rotate3d('.implode(', ', $words).')',
            count($words) === 3 => "{$property}3d(".implode(', ', $words).')',
            default => "{$property}(".implode(', ', $words).')',
        };
    }

    /**
     * @return array{0: string, 1: array<int, string>} The value for older browsers and what the original needs.
     */
    private function plainValue(string $property, string $value): array
    {
        if ($property === 'overflow' && strtolower($value) === 'clip') {
            return ['hidden', ['(overflow: clip)']];
        }

        $features = [];
        $plain = (string) preg_replace(self::VIEWPORT[0], '$1', $value, -1, $count);

        if ($count > 0) {
            $features[] = self::VIEWPORT[1];
        }

        $plain = (string) preg_replace_callback('/(?<=\d)(cqw|cqi|cqh|cqb|cqmin|cqmax)\b/i', fn (array $match): string => self::CONTAINER_UNITS[strtolower($match[1])], $plain, -1, $count);

        if ($count > 0) {
            $features[] = '(width: 1cqw)';
        }

        // The innermost mix first, so the outer one is worked out from plain colors.
        while (($start = strripos($plain, 'color-mix(')) !== false && preg_match('/'.self::NESTED.'/', substr($plain, $start), $match) === 1) {
            $features[] = self::MIX;
            $parts = array_map('trim', $this->split(substr($match[0], 1, -1), ','));
            $plain = substr($plain, 0, $start).$this->mix($parts[1] ?? 'transparent', $parts[2] ?? 'transparent').substr($plain, $start + strlen('color-mix') + strlen($match[0]));
        }

        return [$plain, array_values(array_unique($features))];
    }

    /**
     * The nearest color: exact when both are known, see-through when mixed with transparent, else the one with the larger share.
     */
    private function mix(string $first, string $second): string
    {
        [$colorA, $shareA] = $this->share($first);
        [$colorB, $shareB] = $this->share($second);
        $shareA ??= $shareB === null ? 50.0 : 100 - $shareB;
        $shareB ??= 100 - $shareA;
        $weight = $shareA + $shareB > 0 ? $shareA / ($shareA + $shareB) : 0.5;
        $alpha = min(1, ($shareA + $shareB) / 100);

        if (strtolower($colorA) === 'transparent' || strtolower($colorB) === 'transparent') {
            [$color, $share] = strtolower($colorB) === 'transparent' ? [$colorA, $weight] : [$colorB, 1 - $weight];
            $opacity = round($share * $alpha, 3);
            $channels = $this->channels($color);

            return $channels !== null ? "rgba({$channels}, {$opacity})" : ($opacity >= 0.5 ? $color : 'transparent');
        }

        $hexA = $this->hex($colorA);
        $hexB = $this->hex($colorB);

        if ($hexA === null || $hexB === null || $alpha < 1) {
            return $weight >= 0.5 ? $colorA : $colorB;
        }

        $channelsB = sscanf($hexB, '#%02x%02x%02x');

        return vsprintf('#%02x%02x%02x', array_map(fn (int $channel, int $other): int => (int) round($channel * $weight + $other * (1 - $weight)), sscanf($hexA, '#%02x%02x%02x'), $channelsB));
    }

    /**
     * @return array{0: string, 1: ?float} "var(--inv-text) 10%" gives the color and 10.
     */
    private function share(string $part): array
    {
        return preg_match('/^(.*?)\s+(\d*\.?\d+)%$/s', $part, $match) === 1 ? [trim($match[1]), (float) $match[2]] : [$part, null];
    }

    private function channels(string $color): ?string
    {
        $hex = $this->hex($color);

        if ($hex !== null) {
            return HexColor::channels($hex);
        }

        return preg_match('/^var\(\s*(--[\w-]+)\s*\)$/', $color, $match) === 1 && in_array($match[1], self::CHANNELS, true) ? "var({$match[1]}-rgb)" : null;
    }

    /**
     * A written out color, or a variable of the design itself that holds one, as "#rrggbb".
     */
    private function hex(string $color): ?string
    {
        $color = strtolower(trim($color));
        $color = ['white' => '#ffffff', 'black' => '#000000'][$color] ?? $color;

        if (preg_match('/^var\(\s*(--[\w-]+)\s*\)$/i', $color, $match) === 1) {
            return collect($this->colors)->first(fn (string $hex, string $name): bool => strtolower($name) === $match[1]);
        }

        return match (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/', $color)) {
            1 => strlen($color) === 4 ? (string) preg_replace('/([0-9a-f])/', '$1$1', $color) : $color,
            default => null,
        };
    }
}
