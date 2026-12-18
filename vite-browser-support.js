// Stops the build when its CSS or JavaScript needs a newer browser than the oldest one the site supports, going by
// MDN's compatibility data. CSS passes inside an @supports block that asks for the feature, after a plain declaration
// of the same property in its rule, or when listed in OPTIONAL. Markup and PHP that write inline styles are not seen.
import { createRequire } from 'node:module';
import postcss from 'postcss';
import selectorParser from 'postcss-selector-parser';
import valueParser from 'postcss-value-parser';
import { parseAst } from 'vite';

const compat = createRequire(import.meta.url)('@mdn/browser-compat-data');
const { css, javascript } = compat;

// Newer features the pages do fine without: an old browser ignores them and nothing moves, hides or stops working.
// A key is a property (all its values), "property: value", ":selector" or "@rule"; a pattern allows it only in the
// rules it matches. Look at the page without the feature before adding one.
const OPTIONAL = {
    // Pointers, scroll bars, selection and form details.
    cursor: true,
    resize: true,
    'appearance: auto': true,
    'accent-color': true,
    'print-color-adjust': true,
    ':file-selector-button': true,
    ':backdrop': true,
    'scrollbar-width': true,
    'scroll-behavior': true,
    'scroll-snap-stop': true,
    'overscroll-behavior': true,
    'overscroll-behavior-x': true,
    'overscroll-behavior-y': true,
    'transition-behavior': true,

    // Text: the next font in the list is used, and only very long words wrap differently.
    'font-family: ui-sans-serif': true,
    'font-family: ui-serif': true,
    'font-family: ui-monospace': true,
    'text-decoration: dotted': true,
    'text-underline-offset': true,
    'overflow-wrap: anywhere': true,

    // The browser draws its own focus ring.
    ':focus-visible': true,

    // Laravel's own pagination views and the crayon effect.
    ':is': /\.dark\\:|:is\(\.dark|data-inv-crayon/,
    ':where': /\.rtl\\:/,

    // Pointer cursor; sideways clipping (.inv-clip-sides does it too); the li part of a list that :is() skips alone.
    ':has': /^label:has|\[data-inv-pages\]:has|blockquote,cite/,

    // invitation.css "overflow: clip" closes the page's sides where overflow-x cannot.
    'overflow-x: clip': true,

    // Photos keep their own proportions. A box with only positioned content needs a padded ::before instead.
    'aspect-ratio': / img(,|$| )|canvas|button|gallery-grid__wide|slideshow__main|__img|__photo|portrait|inv-photo--none|aspect-/,

    // Tilted prints hang straight: their "transform" belongs to the entrance animation.
    rotate: /\.inv-(collage|polaroids)__item/,
    scale: /\.inv-polaroids__dot/,

    // Placed through its content (invitation.css "Older browsers"); depth motion sets "none".
    translate: /\.inv-cover-photo--free|\[data-inv-depth\]/,

    // The fade of a cover photo has -webkit-mask-composite beside it, under another value name.
    'mask-composite': /\.inv-cover-photo--faded/,

    // Only names the box to measure; what is measured in cqw or @container is checked itself.
    'container-type': true,
};

// Calls in packages that were looked up: their own methods with the same name, calls after a check for the feature,
// wrappers that only run when a page uses them, and screens behind the login.
const OPTIONAL_IN_PACKAGES = {
    'node_modules/alpinejs/': ['.toReversed()', '.toSorted()', '.toSpliced()'],
    'node_modules/sweetalert2/': ['.showPopover()'],
    'vendor/livewire/': ['.toReversed()', '.toSorted()', '.toSpliced()', '.toArray()', '.defer()', '.checkVisibility()', '.replaceAll()', '.showModal()'],
};

const BROWSER_KEYS = { chrome: 'chrome_android', ios: 'safari_ios' };

function isOptional(label, place = '') {
    const entry = OPTIONAL[label] ?? OPTIONAL[label.split(': ')[0]];

    return entry instanceof RegExp ? entry.test(place) : entry === true;
}

function parseTargets(targets) {
    return targets.map((target) => {
        const [, browser, version] = /^([a-z]+)([\d.]+)$/.exec(target) ?? [];

        if (! BROWSER_KEYS[browser]) {
            throw new Error(`browser-support: unknown target "${target}".`);
        }

        return { key: BROWSER_KEYS[browser], name: target, version: parseFloat(version) };
    });
}

// The targets that lack a feature; one MDN does not describe counts as supported. A prefixed form counts when
// hasPrefixed(prefix) says the page has it too.
function missingIn(feature, targets, hasPrefixed = () => false) {
    const support = feature?.__compat?.support;

    if (! support) {
        return [];
    }

    return targets.filter(({ key, version }) => {
        const statements = [support[key] ?? []].flat();

        return statements.length > 0 && ! statements.some((statement) => {
            const added = String(statement.version_added).replace('≤', '');

            return ! statement.flags && (! statement.prefix || hasPrefixed(statement.prefix)) && ! statement.alternative_name
                && /^\d/.test(added) && parseFloat(added) <= version
                && ! (parseFloat(String(statement.version_removed).replace('≤', '')) <= version);
        });
    });
}

const LENGTH_UNITS = {
    viewport_percentage_units_small: /^[\d.+-]+sv(h|w|min|max|i|b)$/i,
    viewport_percentage_units_dynamic: /^[\d.+-]+dv(h|w|min|max|i|b)$/i,
    viewport_percentage_units_large: /^[\d.+-]+lv(h|w|min|max|i|b)$/i,
    container_query_length_units: /^[\d.+-]+cq(w|h|i|b|min|max)$/i,
};

// [label, MDN feature] for everything a declaration's value uses.
function valueFeatures(property, value) {
    const features = [];

    valueParser(value).walk((node) => {
        if (node.type === 'function' && (node.value.toLowerCase() === 'url' || property === 'clip')) {
            return false;
        }

        if (node.type === 'function') {
            const name = node.value.toLowerCase();
            const feature = css.types.color?.[name] ?? css.types[name] ?? css.types['transform-function']?.[name]
                ?? css.types['basic-shape']?.[name] ?? css.types.image?.[name] ?? css.types['filter-function']?.[name] ?? css.types['easing-function']?.[name];
            features.push([`${name}()`, feature]);
        } else if (node.type === 'word') {
            for (const [key, pattern] of Object.entries(LENGTH_UNITS)) {
                if (pattern.test(node.value)) {
                    features.push([node.value.replace(/^[\d.+-]+/, ''), css.types.length[key]]);
                }
            }

            const keyword = node.value.toLowerCase();

            if (/^[a-z][a-z-]*$/.test(keyword) && ! ['support', 'description'].includes(keyword)) {
                features.push([`${property}: ${keyword}`, css.properties[property]?.[keyword]]);
            }
        }
    });

    return features;
}

function declarationProblems(declaration, targets) {
    const property = declaration.prop.toLowerCase();

    if (/^-(webkit|moz|ms|o)-/.test(property)) {
        return [];
    }

    const hasPrefixed = (prefix) => declaration.parent.some((node) => node.type === 'decl' && node.prop === prefix + property);
    const features = [...(property.startsWith('--') ? [] : [[property, css.properties[property]]]), ...valueFeatures(property, declaration.value)];

    // A value of a property that is missing as a whole says nothing new.
    const isWholeMissing = features[0]?.[0] === property && missingIn(features[0][1], targets, hasPrefixed).length > 0;

    return (isWholeMissing ? features.slice(0, 1) : features).map(([label, feature]) => [label, missingIn(feature, targets, hasPrefixed)])
        .filter(([label, missing]) => missing.length > 0 && ! isOptional(label, declaration.parent.selector));
}

// "color: #333; color: color-mix(...)": the first one stays in a browser that drops the second. With var() in it the
// second is never dropped, only worthless once the variable is filled in.
function hasPlainDeclarationBefore(declaration, targets) {
    if (declaration.value.includes('var(') || declaration.prop.startsWith('--')) {
        return false;
    }

    for (let node = declaration.prev(); node; node = node.prev()) {
        if (node.type === 'decl' && node.prop === declaration.prop && declarationProblems(node, targets).length === 0) {
            return true;
        }
    }

    return false;
}

// What lies inside "@supports (...)" is only read by browsers that have the feature. "@supports not (...)" is the
// opposite: it is written for the old ones, so it is checked like the rest.
function isGuarded(node) {
    for (let parent = node.parent; parent; parent = parent.parent) {
        if (parent.type === 'atrule' && parent.name === 'supports' && ! /^\s*not\b/i.test(parent.params)) {
            return true;
        }
    }

    return false;
}

const SELECTOR_NAMES = /\.(?:\\.|[\w-])+|\[[^\]]+\]|[a-z][\w-]*/gi;

// Classes, attributes and tags of the element a selector ends on: ".a > .b[c]::after" gives ".b" and "[c]".
const endNames = (selector) => selector.split(',').flatMap((part) => part.replace(/::?[\w-]+(\([^()]*\))?/g, '').trim().split(/[\s>+~]+/).pop().match(SELECTOR_NAMES) ?? []);

// What one "@supports not" test also stands for.
const TESTED_BY = { scale: 'translate', rotate: 'translate', cqw: 'container-type', '@container': 'container-type' };

// "@supports not (translate: 0) { .inv-ornament {...} }" covers "translate" in the rules that end on the same element.
function replacements(root) {
    const found = [];

    root.walkAtRules('supports', (atRule) => {
        const [, property, value] = /^\s*not\s*\(\s*([a-z-]+)\s*:\s*([^)]*)/i.exec(atRule.params) ?? [];

        if (property) {
            atRule.walkRules((rule) => found.push({ property, value, names: endNames(rule.selector) }));
        }
    });

    return (label, selector = '') => {
        const [property, keyword] = (TESTED_BY[label] ?? label).split(': ');
        const names = endNames(selector);

        return found.some((entry) => entry.property === property && (! keyword || entry.value.split(/\s+/).includes(keyword)) && entry.names.some((name) => names.includes(name)));
    };
}

// postcss-legacy-fallbacks.js writes the same rule without :is() right after it. The minifier may have split a list of
// selectors into several rules with the same body, with the twin after the last one.
function hasPlainTwin(rule) {
    const body = String(rule.nodes);
    let next = rule.next();

    while (next?.type === 'rule' && String(next.nodes) === body) {
        next = next.next();
    }

    return next?.name === 'supports' && /^\s*not\s*selector\(/.test(next.params);
}

export function cssProblems(source, targets) {
    const problems = new Map();
    const root = postcss.parse(source);
    const isReplaced = replacements(root);
    const report = (label, missing, where) => {
        if (missing.length === 0 || isOptional(label, where)) {
            return;
        }

        const problem = problems.get(label) ?? { label, missing: missing.map(({ name }) => name), places: new Set() };
        problem.places.add(where);
        problems.set(label, problem);
    };

    root.walk((node) => {
        if (node.type === 'comment' || isGuarded(node)) {
            return;
        }

        if (node.type === 'decl') {
            const found = declarationProblems(node, targets)
                .filter(([label]) => ! isReplaced(label, node.parent.selector));

            if (found.length > 0 && ! hasPlainDeclarationBefore(node, targets)) {
                found.forEach(([label, missing]) => report(label, missing, `${node.parent.selector ?? `@${node.parent.name}`} { ${node.prop}: ${node.value} }`));
            }
        } else if (node.type === 'atrule') {
            if (! isReplaced(`@${node.name}`, node.first?.selector)) {
                report(`@${node.name}`, missingIn(css['at-rules'][node.name], targets), `@${node.name} ${node.params}`);
            }


            if (node.name === 'media' && /[<>]/.test(node.params)) {
                report('@media range', missingIn(css['at-rules'].media.range_syntax, targets), `@media ${node.params}`);
            }
        } else if (node.type === 'rule' && ! node.parent?.name?.endsWith('keyframes')) {
            if (node.parent.type === 'rule') {
                report('nested rule', missingIn(css.selectors.nesting, targets), node.selector);
            }

            selectorParser((root) => root.walkPseudos((pseudo) => {
                const name = pseudo.value.replace(/^::?/, '').toLowerCase();

                if (hasPlainTwin(node) && ['is', 'where', 'not'].includes(name)) {
                    return;
                }

                if (name === 'not' && pseudo.nodes.length > 1) {
                    report(':not(a, b)', missingIn(css.selectors.not.selector_list, targets), node.selector);
                }

                if (! name.startsWith('-')) {
                    report(`:${name}`, missingIn(css.selectors[name], targets), node.selector);
                }
            })).processSync(node.selector);
        }
    });

    return [...problems.values()];
}

// Methods by name: { at: [feature of Array, feature of String...] } and the same for "Object.hasOwn".
const methods = new Map();
const statics = new Map();
const globals = new Map();

for (const [builtin, members] of Object.entries(javascript.builtins)) {
    globals.set(builtin, members);

    for (const [name, feature] of Object.entries(members)) {
        if (name !== '__compat' && feature.__compat) {
            const isStatic = ! [feature.__compat.spec_url ?? []].flat().some((url) => url.includes('prototype'));
            const key = isStatic ? `${builtin}.${name}` : name;
            const map = isStatic ? statics : methods;
            map.set(key, [...(map.get(key) ?? []), feature]);
        }
    }
}

// Browser APIs newer than the targets' era that pages like these reach for.
const API_METHODS = {
    roundRect: compat.api.CanvasRenderingContext2D.roundRect,
    startViewTransition: compat.api.Document.startViewTransition,
    replaceChildren: compat.api.Element.replaceChildren,
    checkVisibility: compat.api.Element.checkVisibility,
    showPopover: compat.api.HTMLElement.showPopover,
    showModal: compat.api.HTMLDialogElement.showModal,
    setHTMLUnsafe: compat.api.Element.setHTMLUnsafe,
    randomUUID: compat.api.Crypto.randomUUID,
    throwIfAborted: compat.api.AbortSignal.throwIfAborted,
};

const API_GLOBALS = {
    structuredClone: compat.api.structuredClone,
    scheduler: compat.api.Window?.scheduler,
    CookieStore: compat.api.CookieStore,
    Highlight: compat.api.Highlight,
};

export function jsProblems(source, targets) {
    const problems = new Map();
    const report = (label, features, node) => {
        const missing = features.length > 0 && features.every((feature) => missingIn(feature, targets).length > 0) ? missingIn(features[0], targets) : [];

        if (missing.length === 0 || isOptional(label)) {
            return;
        }

        const problem = problems.get(label) ?? { label, missing: missing.map(({ name }) => name), places: new Set() };
        problem.places.add(source.slice(Math.max(0, node.start - 30), node.end + 30).replace(/\s+/g, ' '));
        problems.set(label, problem);
    };
    // A name the same file also looks at without calling it ("if (context.roundRect)") is tested for first.
    const tested = new Set();
    const calls = [];

    const walk = (node, parent) => {
        if (! node || typeof node.type !== 'string') {
            return;
        }

        if (node.type === 'MemberExpression' && ! node.computed) {
            const isCallee = ['CallExpression', 'NewExpression'].includes(parent?.type) && parent.callee === node;

            if (! isCallee || parent.optional) {
                tested.add(node.property.name);
            } else {
                calls.push(node);
            }
        } else if (node.type === 'UnaryExpression' && node.operator === 'typeof' && node.argument.type === 'Identifier') {
            tested.add(node.argument.name);
        } else if (['CallExpression', 'NewExpression'].includes(node.type) && node.callee.type === 'Identifier') {
            calls.push(node.callee);
        }

        for (const value of Object.values(node)) {
            if (Array.isArray(value)) {
                value.forEach((child) => walk(child, node));
            } else if (value && typeof value === 'object') {
                walk(value, node);
            }
        }
    };
    walk(parseAst(source), null);

    for (const node of calls) {
        if (node.type === 'Identifier') {
            if (! tested.has(node.name)) {
                report(`${node.name}()`, [globals.get(node.name) ?? API_GLOBALS[node.name]].filter(Boolean), node);
            }

            continue;
        }

        const name = node.property.name;

        if (tested.has(name)) {
            continue;
        }

        const onBuiltin = node.object.type === 'Identifier' ? statics.get(`${node.object.name}.${name}`) : null;
        report(onBuiltin ? `${node.object.name}.${name}()` : `.${name}()`, onBuiltin ?? (methods.get(name) ?? (API_METHODS[name] ? [API_METHODS[name]] : [])), node);
    }

    return [...problems.values()];
}

export default function browserSupport() {
    let targets = [];
    const scripts = new Map();

    return {
        name: 'browser-support',
        apply: 'build',
        enforce: 'post',
        // Each file as written, so that what a package needs can be told apart from what our own code needs.
        transform(code, id) {
            const file = id.split('?')[0].replaceAll('\\', '/');

            if (/\.m?js$/.test(file) && ! file.includes('\0')) {
                const name = file.replace(/^.*?\/(?=(resources|node_modules|vendor)\/)/, '');
                const known = Object.entries(OPTIONAL_IN_PACKAGES).find(([path]) => name.startsWith(path))?.[1] ?? [];
                scripts.set(name, jsProblems(code, targets).filter(({ label }) => ! known.includes(label)));
            }
        },
        configResolved(config) {
            targets = parseTargets([config.build.target].flat());
        },
        generateBundle: {
            order: 'post',
            handler(options, bundle) {
                const lines = [];
                const found = [
                    ...scripts,
                    ...Object.entries(bundle).filter(([file]) => file.endsWith('.css')).map(([file, output]) => [file, cssProblems(String(output.source), targets)]),
                ];

                for (const [file, problems] of found) {
                    for (const { label, missing, places } of problems) {
                        const [first, ...others] = places;
                        lines.push(`  ${file}: ${label} is missing in ${missing.join(', ')}\n      ${first.slice(0, 200)}${others.length > 0 ? `  (+${others.length} more)` : ''}`);
                    }
                }

                if (lines.length > 0) {
                    this.error(`These would break on the oldest supported browsers (${targets.map(({ name }) => name).join(', ')}):\n${lines.join('\n')}\n\n`
                        + 'Add a plain value before it, put it in an @supports block, or list it in OPTIONAL (vite-browser-support.js) when the page is fine without it.');
                }
            },
        },
    };
}
