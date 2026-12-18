<?php

namespace Tests\Unit;

use App\Services\Template\HtmlDesign\CssScoper;
use App\Services\Template\HtmlDesign\OlderBrowserCss;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Plain values for older phone browsers in the stylesheet of an uploaded design.
 */
class OlderBrowserCssTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function rules(): array
    {
        $mix = '(color: color-mix(in srgb, red 50%, blue))';

        return [
            'nothing newer stays as written' => ['.a { color: red; margin: 0 }', '.d .a{ color: red; margin: 0 }'],
            'viewport units' => ['.a{min-height:100svh}', '.d .a{min-height: 100vh;}@supports (height: 1svh){.d .a{min-height: 100svh;}}'],
            'the own plain value is kept' => ['.a{height:90vh;height:100dvh}', '.d .a{height:90vh;}@supports (height: 1svh){.d .a{height: 100dvh;}}'],
            'theme color with transparent' => ['.a{color:color-mix(in srgb, var(--inv-text) 20%, transparent)}', ".d .a{color: rgba(var(--inv-text-rgb), 0.2);}@supports {$mix}{.d .a{color: color-mix(in srgb, var(--inv-text) 20%, transparent);}}"],
            'two written out colors' => ['.a{color:color-mix(in srgb, #000 50%, white)}', ".d .a{color: #808080;}@supports {$mix}{.d .a{color: color-mix(in srgb, #000 50%, white);}}"],
            'a color variable of the design' => [':root{--gold:#c90}.a{color:color-mix(in srgb, var(--gold), transparent)}', ".d{--gold:#c90}.d .a{color: rgba(204, 153, 0, 0.5);}@supports {$mix}{.d .a{color: color-mix(in srgb, var(--gold), transparent);}}"],
            'separate transforms' => ['.a{translate:-50% 0;rotate:3deg;transform:skewX(2deg)}', '.d .a{translate:-50% 0;rotate:3deg;transform:skewX(2deg)}@supports not (translate: 0){.d .a{transform: translate(-50%, 0) rotate(3deg) skewX(2deg);}}'],
            'sides in one' => ['.a{inset:0 1rem;padding-inline:calc(1rem + 2px)}', '.d .a{top: 0;right: 1rem;bottom: 0;left: 1rem;padding-inline-start: calc(1rem + 2px);padding-inline-end: calc(1rem + 2px);}'],
            'clipped overflow' => ['.a{overflow:clip}', '.d .a{overflow: hidden;}@supports (overflow: clip){.d .a{overflow: clip;}}'],
            'container units' => ['.a{font-size:min(2rem, 8cqw)}', '.d .a{font-size: min(2rem, 8vw);}@supports (width: 1cqw){.d .a{font-size: min(2rem, 8cqw);}}'],
            'a newer selector does not take the others along' => ['.a, .a:focus-visible{color:red}', '.d .a{color:red}.d .a:focus-visible{color:red}'],
            'widths compared with a sign' => ['@media (width <= 500px){.a{color:red}}', '@media (max-width: 500px){.d .a{color:red}}'],
            'widths between two values' => ['@media screen and (30rem <= width < 60rem){.a{color:red}}', '@media screen and (min-width: 30rem) and (max-width: 59.999rem){.d .a{color:red}}'],
            'animations' => ['@keyframes up{from{translate:0 10px;opacity:0}}', '@keyframes up{from{opacity:0;transform: translate(0, 10px);}}@supports (translate: 0){@keyframes up{from{translate:0 10px;opacity:0}}}'],
            'what the designer guarded stays as written' => ['@supports (height: 1dvh){.a{height:100dvh}}', '@supports (height: 1dvh){.d .a{height:100dvh}}'],
            'quotes and brackets hold together' => ['.a::before{content:"a;b:c";height:1svh}', '.d .a::before{content:"a;b:c";height: 1vh;}@supports (height: 1svh){.d .a::before{height: 1svh;}}'],
        ];
    }

    #[DataProvider('rules')]
    public function test_newer_css_gets_a_plain_form(string $css, string $expected): void
    {
        $result = (new CssScoper('.d', [], '/'))->process($css);

        $this->assertSame($expected, $result['css']);
        $this->assertSame([], $result['errors']);
        $this->assertSame([], $result['warnings']);
    }

    public function test_css_without_a_plain_form_is_reported_once(): void
    {
        $scoper = new CssScoper('.d', [], '/');
        $warnings = $scoper->process('.a:has(p){color:red} .b:has(i){color:oklch(60% 0.1 20)} @container (width > 20rem){.a{color:red}}')['warnings'];

        $this->assertCount(3, $warnings);
        $this->assertSame([], $scoper->process('.b{color:#a33;color:oklch(60% 0.1 20)}')['warnings']);
    }

    public function test_inline_styles_that_need_a_newer_browser_are_recognised(): void
    {
        $this->assertTrue(OlderBrowserCss::isNewer('min-height: 100svh'));
        $this->assertTrue(OlderBrowserCss::isNewer('color: red; rotate: 3deg'));
        $this->assertFalse(OlderBrowserCss::isNewer('transform: rotate(3deg); color: #a33; width: 50vw'));
    }
}
