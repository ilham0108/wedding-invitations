// Fallbacks for the older Chromium that many Android phones still ship as their own browser (Chromium 9x-10x).
// Those drop a whole declaration using the small/dynamic/large viewport units (svh, dvh, lvh: Chrome 108) or
// color-mix() (Chrome 111): the page then lost its root font size, cover heights and mixed colors on such phones.
// Such a declaration keeps a plain value in place (vh/vw units, the nearest single color), and the original goes
// into an @supports block right after its rule, which only newer browsers apply. Two declarations in one rule would
// do for most properties, but the CSS minifier merges those when they hold var(), and a custom property is valid
// whatever its value, so old browsers would keep the copy they cannot use.

const VIEWPORT_UNIT = /(\d)[sdl](vh|vw|vmin|vmax)\b/g;
const FEATURES = {
    viewport: '(height: 1svh)',
    mix: '(color: color-mix(in srgb, red 50%, blue))',
};

// The argument list of the function call starting at index $open (the "(" position), split on top-level commas.
function callArguments(value, open) {
    const parts = [];
    let depth = 0;
    let start = open + 1;

    for (let index = open; index < value.length; index++) {
        const char = value[index];

        if (char === '(') {
            depth++;
        } else if (char === ')' && --depth === 0) {
            parts.push(value.slice(start, index).trim());

            return { parts, end: index };
        } else if (char === ',' && depth === 1) {
            parts.push(value.slice(start, index).trim());
            start = index + 1;
        }
    }

    return null;
}

function hexChannels(color) {
    const match = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.exec(color.trim());

    if (! match) {
        return null;
    }

    const hex = match[1].length === 3 ? [...match[1]].map((digit) => digit + digit).join('') : match[1];

    return [0, 2, 4].map((offset) => parseInt(hex.slice(offset, offset + 2), 16));
}

// Colors that also come as channels in a "-rgb" twin: App\Services\Invitation\ThemeResolver and SectionColors write the
// --inv ones, each design its own.
const CHANNEL_VARIABLE = /^var\((--(?:inv-(?:primary|on-primary|secondary|accent-text|bg|surface|text|section-text)|mg-ink|bc-section-bg))\)$/;

// "var(--inv-text) 10%" -> ['var(--inv-text)', 10]; the share is null when not written.
function colorAndShare(part) {
    const match = /^(.*?)\s+(\d*\.?\d+)%$/.exec(part);

    return match ? [match[1].trim(), parseFloat(match[2])] : [part.trim(), null];
}

// The nearest color an old browser can show: the exact mix when both colors are written out, a see-through
// color when one side is transparent and the other is written out, otherwise whichever color has the larger share.
function plainMix(first, second) {
    // "var(--inv-bg) var(--inv-tint), transparent": the share itself is a variable, only usable as the alpha.
    const variableShare = /^(var\([^)]+\))\s+(var\([^)]+\))$/.exec(first);

    if (variableShare && second.toLowerCase() === 'transparent') {
        const name = CHANNEL_VARIABLE.exec(variableShare[1])?.[1];

        return name ? `rgba(var(${name}-rgb), ${variableShare[2]})` : variableShare[1];
    }

    let [colorA, shareA] = colorAndShare(first);
    let [colorB, shareB] = colorAndShare(second);
    shareA ??= shareB === null ? 50 : 100 - shareB;
    shareB ??= 100 - shareA;

    const total = shareA + shareB;
    const weight = total > 0 ? shareA / total : 0.5;
    const alpha = Math.min(1, total / 100);
    const isClear = (color) => color.toLowerCase() === 'transparent';

    if (isClear(colorA) || isClear(colorB)) {
        const [color, share] = isClear(colorB) ? [colorA, weight] : [colorB, 1 - weight];
        const channels = hexChannels(color);

        if (channels) {
            return `rgba(${channels.join(', ')}, ${+(share * alpha).toFixed(3)})`;
        }

        const name = CHANNEL_VARIABLE.exec(color)?.[1];

        if (name) {
            return `rgba(var(${name}-rgb), ${+(share * alpha).toFixed(3)})`;
        }

        return share * alpha >= 0.5 ? color : 'transparent';
    }

    const channelsA = hexChannels(colorA);
    const channelsB = hexChannels(colorB);

    if (channelsA && channelsB && alpha === 1) {
        return '#' + channelsA.map((channel, index) => Math.round(channel * weight + channelsB[index] * (1 - weight)).toString(16).padStart(2, '0')).join('');
    }

    return weight >= 0.5 ? colorA : colorB;
}

function withoutColorMix(value) {
    let result = value;
    let open;

    // Innermost first, so a mix inside a mix is already plain when the outer one is worked out.
    while ((open = result.lastIndexOf('color-mix(')) !== -1) {
        const call = callArguments(result, open + 'color-mix'.length);

        if (! call || call.parts.length !== 3) {
            return null;
        }

        result = result.slice(0, open) + plainMix(call.parts[1], call.parts[2]) + result.slice(call.end + 1);
    }

    return result;
}

function plainValue(value) {
    const features = [];
    let result = value;

    if (VIEWPORT_UNIT.test(result)) {
        features.push(FEATURES.viewport);
        result = result.replace(VIEWPORT_UNIT, '$1$2');
    }

    VIEWPORT_UNIT.lastIndex = 0;

    if (result.includes('color-mix(')) {
        features.push(FEATURES.mix);
        result = withoutColorMix(result);
    }

    return result === null || features.length === 0 ? null : { value: result, features };
}

const legacyFallbacks = () => ({
    postcssPlugin: 'legacy-fallbacks',
    Declaration(declaration, { AtRule, Rule }) {
        if (declaration.legacyFallback) {
            return;
        }

        const plain = plainValue(declaration.value);

        const rule = declaration.parent;

        // Keyframes and at-rules such as @font-face cannot hold an @supports block.
        if (! plain || rule?.type !== 'rule' || rule.parent?.name?.endsWith('keyframes')) {
            return;
        }

        const modern = declaration.clone();
        modern.legacyFallback = true;
        rule.after(new AtRule({ name: 'supports', params: plain.features.join(' and ') }).append(new Rule({ selector: rule.selector }).append(modern)));
        declaration.value = plain.value;
        declaration.legacyFallback = true;
    },
});

legacyFallbacks.postcss = true;

export default legacyFallbacks;
