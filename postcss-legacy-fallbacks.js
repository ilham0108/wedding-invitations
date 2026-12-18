// Fallbacks for the older Chromium that many Android phones still ship as their own browser (Chromium 9x-10x).
// Those drop a whole declaration using the small/dynamic/large viewport units (svh, dvh, lvh: Chrome 108) or
// color-mix() (Chrome 111): the page then lost its root font size, cover heights and mixed colors on such phones.
// Such a declaration keeps a plain value in place (vh/vw units, the nearest single color), and the original goes
// into an @supports block right after its rule, which only newer browsers apply. Two declarations in one rule would
// do for most properties, but the CSS minifier merges those when they hold var(), and a custom property is valid
// whatever its value, so old browsers would keep the copy they cannot use.

//
// Two more for Chromium 84-87, which drops a whole rule over one selector it does not know:
// - :is(), :where() and :not(a, b) also get the same rule with every combination written out, in an @supports block
//   only those browsers apply, so the order and weight of the rules stay as they are everywhere else.
// - padding-inline and its like, when they hold var(), become the two physical sides (the minifier does the rest).
import selectorParser from 'postcss-selector-parser';

const VIEWPORT_UNIT = /(\d)[sdl](vh|vw|vmin|vmax)\b/g;
const FEATURES = {
    viewport: '(height: 1svh)',
    mix: '(color: color-mix(in srgb, red 50%, blue))',
    clip: '(overflow: clip)',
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

const GROUPS = [':is', ':where'];
const isGroup = (node) => node.type === 'pseudo' && GROUPS.includes(node.value.toLowerCase());

// The node's own compound: ".a.b" out of ".x > .a.b .c".
function compoundOf(node) {
    const siblings = node.parent.nodes;
    let start = siblings.indexOf(node);
    let end = start;

    while (start > 0 && siblings[start - 1].type !== 'combinator') {
        start--;
    }

    while (end < siblings.length - 1 && siblings[end + 1].type !== 'combinator') {
        end++;
    }

    return siblings.slice(start, end + 1);
}

// One selector per branch of its first :is()/:where(), or null when a branch cannot be written in its place.
function withoutGroup(selector, group) {
    const compound = compoundOf(group);
    const position = selector.index(group);
    const results = [];

    for (const branch of group.nodes) {
        const nodes = branch.nodes;
        const isComplex = nodes.some((node) => node.type === 'combinator');
        const startsWithTag = ['tag', 'universal'].includes(nodes[0]?.type);

        // ".x:is(h1)" turns into "h1.x". ".x :is(.a .b)" becomes ".x .a .b", which leaves out an ".a" around ".x".
        if (nodes.length === 0 || (startsWithTag && compound[0] !== group && ['tag', 'universal'].includes(compound[0].type))
            || (isComplex && (compound[0] !== group || ! [undefined, ' '].includes(selector.at(position - 1)?.value)))) {
            return null;
        }

        const copy = selector.clone();
        const target = copy.at(position);
        const start = copy.at(selector.index(compound[0]));
        const anchor = startsWithTag && start !== target ? start : target;
        nodes.forEach((node) => {
            const part = node.clone();
            part.spaces = { before: '', after: '' };
            copy.insertBefore(anchor, part);
        });
        target.remove();
        results.push(copy);
    }

    return results;
}

// ":not(:is(a, b))" and ":not(a, b)" as ":not(a):not(b)"; false when one holds a whole path (":not(a b)").
function splitNots(selector) {
    for (const not of selector.nodes.filter((node) => node.type === 'pseudo' && node.value === ':not')) {
        const branches = not.nodes.flatMap((branch) => (branch.nodes.length === 1 && isGroup(branch.nodes[0]) ? branch.nodes[0].nodes : [branch]));

        if (branches.some((branch) => branch.nodes.some((node) => node.type === 'combinator' || isGroup(node) || node.value === ':not'))) {
            return false;
        }

        branches.forEach((branch) => {
            selector.insertBefore(not, selectorParser.pseudo({ value: ':not', nodes: [branch.clone()] }));
        });
        not.remove();
    }

    return true;
}

// The rule's selectors for browsers without :is() and the like, or null when they cannot be written out.
function plainSelectors(source) {
    const queue = [...selectorParser().astSync(source).nodes];
    const done = [];

    while (queue.length > 0) {
        const selector = queue.shift();
        const group = selector.nodes.find(isGroup);

        if (group) {
            const branches = withoutGroup(selector, group);

            if (! branches) {
                return null;
            }

            queue.unshift(...branches);
        } else if (splitNots(selector)) {
            done.push(String(selector).trim());
        } else {
            return null;
        }
    }

    // One unknown selector would drop the others with it.
    const known = [...new Set(done)].filter((selector) => ! /:has\(|:is\(|:where\(/.test(selector));

    return known.length > 0 ? known.join(', ') : null;
}

const NEEDS_PLAIN_SELECTOR = /:is\(|:where\(|:not\([^()]*,/;

const SIDES = {
    'padding-inline': ['padding-left', 'padding-right'],
    'padding-block': ['padding-top', 'padding-bottom'],
    'margin-inline': ['margin-left', 'margin-right'],
    'margin-block': ['margin-top', 'margin-bottom'],
    'inset-inline': ['left', 'right'],
    'inset-block': ['top', 'bottom'],
    inset: ['top', 'right', 'bottom', 'left'],
};

// A value that is one part, such as "calc(1rem + 2px)"; "1rem 2rem" sets each side apart.
const isSingleValue = (value) => ! /\s/.test(value.trim().replace(/\((?:[^()]|\((?:[^()]|\([^()]*\))*\))*\)/g, '()'));

const legacyFallbacks = () => ({
    postcssPlugin: 'legacy-fallbacks',
    Rule(rule, { AtRule }) {
        if (rule.legacyFallback || ! NEEDS_PLAIN_SELECTOR.test(rule.selector) || rule.parent?.name?.endsWith('keyframes')) {
            return;
        }

        rule.legacyFallback = true;
        const selector = plainSelectors(rule.selector);

        if (selector) {
            const plain = rule.clone({ selector });
            plain.legacyFallback = true;
            rule.after(new AtRule({ name: 'supports', params: 'not selector(:is(a))' }).append(plain));
        }
    },
    Declaration(declaration, { AtRule, Rule }) {
        if (declaration.legacyFallback) {
            return;
        }

        if (SIDES[declaration.prop] && declaration.value.includes('var(') && isSingleValue(declaration.value)) {
            declaration.replaceWith(SIDES[declaration.prop].map((prop) => declaration.clone({ prop })));

            return;
        }

        // "overflow: clip" (Chrome 90, iOS 16). One side alone stays as it is: "hidden" there would make the other side scroll.
        const plain = declaration.prop === 'overflow' && declaration.value === 'clip'
            ? { value: 'hidden', features: [FEATURES.clip] }
            : plainValue(declaration.value);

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
