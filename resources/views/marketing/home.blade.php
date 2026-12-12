{{--
    Marketing home (playful wedding design, DESIGN.md section 1). Copy and photos come from the admin CMS
    ($content, config/site-content.php); templates and plans from the database. The page leads with the
    product itself: a real published template running in a phone frame.
--}}
@php
    $hero = $content['hero'];
    $demo = $content['demo'];
    $steps = $content['steps'];
    $featureItems = $content['features']['items'];
    $cta = $content['cta'];
    $em = fn (?string $text): string => \App\Support\Emphasis::html($text);

    $demoTemplate = $templates->firstWhere('slug', $demo['template']) ?? $templates->first();
    $demoOptions = $templates->map(fn ($template): array => [
        'slug' => $template->slug,
        'name' => $template->name,
        'embed' => route('templates.preview', ['template' => $template, 'embed' => 1]),
        'full' => route('templates.preview', $template),
    ])->values();
    $sectionLabels = collect(config('invitation.sections'))->map(fn (array $section): string => __($section['label']));

    // Rows of the pricing table: features at least one plan includes, in catalogue order.
    $planFeatures = $plans->mapWithKeys(fn ($plan): array => [$plan->id => $plan->resolvedFeatures()]);
    $featureRows = collect($features)->keys()->filter(
        fn (string $key): bool => $planFeatures->contains(fn (array $values): bool => ($values[$key] ?? false) !== false)
    );
    $categoryOf = fn ($template): string => (string) $template->category->slug;

    // The hero sticker states the free plan's real guest limit, or is left out.
    $freePlan = $plans->first(fn ($plan): bool => (bool) $plan->is_free);
    $freeGuests = $freePlan ? ($planFeatures[$freePlan->id]['max_guests'] ?? null) : null;

    // Sample invitation drawn in the hero phone: a Saturday a couple of months ahead, so it never shows a past date.
    $sampleDate = now()->addMonths(2)->next(\Illuminate\Support\Carbon::SATURDAY)->translatedFormat('l, j F Y');
    $sampleLink = preg_replace('#^https?://#', '', route('invitations.personal', ['slug' => 'raka-sinta', 'token' => 'h8Kq2']));

    // Falling petals: fixed positions and timings so the page renders the same every time; all done within 5 s.
    $petalColors = ['#f3c6c3', '#e58a8f', '#fbe3df', '#ffffff', '#ecaaa7'];
    $petals = collect(range(0, 21))->map(function (int $i) use ($petalColors): string {
        $size = 10 + ($i * 7) % 9;

        return sprintf(
            'left:%d%%;width:%dpx;height:%dpx;background:%s;--t:%.2fs;--d:%.1fs;--dx:%dpx;--r:%ddeg',
            ($i * 37 + 11) % 100, $size, (int) round($size * 1.25), $petalColors[$i % count($petalColors)],
            3 + (($i * 17) % 10) / 10 * 1.2, (($i * 13) % 10) / 10, ($i % 2 ? 1 : -1) * (30 + ($i * 11) % 50), ($i * 47) % 360,
        );
    });

    // Features grouped by when the couple needs them; items saved before groups existed count as "before".
    $moments = config('site-content.moments');
    $featureGroups = collect($featureItems)
        ->groupBy(fn (array $item): string => array_key_exists($item['moment'] ?? '', $moments) ? $item['moment'] : array_key_first($moments))
        ->sortBy(fn ($items, string $moment): int => array_search($moment, array_keys($moments), true));
    $groupStyles = [
        'before' => ['card' => 'bg-mk-blush', 'title' => 'text-mk-rose-dark', 'line' => 'border-[#e9b8b4]', 'text' => 'text-mk-soft'],
        'day' => ['card' => 'bg-mk-sage lg:mt-7', 'title' => 'text-mk-sage-ink', 'line' => 'border-[#b9c6a6]', 'text' => 'text-[#4a4a40]'],
        'after' => ['card' => 'border-2 border-mk-ink bg-white shadow-[5px_5px_0_#3a2a2e]', 'title' => 'text-mk-rose-dark', 'line' => 'border-mk-line', 'text' => 'text-mk-soft'],
    ];
    $tilts = [-3, 2, -1.5, 2.5, -2, 1.5, -2.5, 1, -1];
    $heart = 'M12 21s-7-4.4-9.5-9C.8 8.6 2.6 4.5 6.4 4.5c2.2 0 3.6 1.3 4.6 2.8 1-1.5 2.4-2.8 4.6-2.8 3.8 0 5.6 4.1 3.9 7.5C19 16.6 12 21 12 21z';
@endphp

<x-layouts.marketing :title="$hero['seo_title'] ?: \App\Support\Emphasis::plain($hero['title'])" :description="$hero['seo_description'] ?: $hero['subtitle']" :image="$shareImage">
    <x-slot:head>
        {{-- JSON_HEX_TAG: a "</script>" in CMS text cannot close this tag. --}}
        <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@graph' => $structuredData], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    </x-slot:head>

    {{-- Hero: copy on the left; on the right the guest's view, a phone in a wedding arch with the WhatsApp message they got. --}}
    <section class="relative overflow-hidden" x-data="{ petals: true, replay() { this.petals = false; setTimeout(() => this.petals = true, 40); } }">
        <template x-if="petals">
            <div class="mk-petals pointer-events-none absolute inset-0 z-[5] overflow-hidden" aria-hidden="true">
                @foreach ($petals as $petal)
                    <span class="mk-petal" style="{{ $petal }}"></span>
                @endforeach
            </div>
        </template>

        <svg class="absolute left-[3%] top-10 h-8 w-8 fill-[#f3c6c3]" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $heart }}" /></svg>
        <svg class="absolute right-[4%] top-16 h-5 w-5 rotate-[20deg] fill-mk-petal" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $heart }}" /></svg>

        <div class="relative mx-auto flex max-w-6xl flex-wrap items-center gap-12 px-4 pb-20 pt-12 sm:px-6 lg:pt-14">
            <div class="min-w-0 flex-[1_1_460px]">
                @if (filled($hero['badge']))
                    <p class="mk-eyebrow mk-rise">{{ $hero['badge'] }}</p>
                @endif
                <h1 class="mk-serif mk-scribble mk-rise mk-rise-2 mt-3 text-[2.4rem] leading-[1.1] text-mk-ink sm:text-[3.2rem] lg:text-[3.5rem]">{!! $em($hero['title']) !!}</h1>
                @if (filled($hero['subtitle']))
                    <p class="mk-rise mk-rise-3 mt-6 max-w-lg text-lg leading-relaxed text-mk-soft">{{ $hero['subtitle'] }}</p>
                @endif

                {{-- Signing up is the main action; the demo is the quieter second one. --}}
                <div class="mk-rise mk-rise-3 mt-8 flex flex-col gap-3.5 sm:flex-row sm:flex-wrap">
                    <a href="{{ route('register') }}" class="mk-wig inline-flex h-[3.25rem] items-center justify-center rounded-full bg-mk-rose px-8 text-base font-semibold text-white shadow-[0_4px_0_#8e3a46] hover:bg-mk-rose-dark">{{ $hero['primary_label'] }}</a>
                    @if (filled($hero['secondary_label']) && $demoTemplate)
                        <a href="#demo" class="mk-wig inline-flex h-[3.25rem] items-center justify-center rounded-full border-2 border-mk-ink bg-white px-8 text-base font-semibold text-mk-ink shadow-[0_4px_0_#3a2a2e] hover:bg-mk-blush">{{ $hero['secondary_label'] }}</a>
                    @endif
                </div>

                @if ($hero['items'] !== [])
                    <ul class="mk-rise mk-rise-3 mt-9 flex flex-wrap gap-2.5 text-sm font-medium text-mk-ink">
                        @foreach ($hero['items'] as $item)
                            <li @class([
                                'flex items-center gap-2 rounded-full px-3.5 py-2',
                                'bg-mk-blush' => $loop->index % 3 === 0,
                                'bg-mk-sage' => $loop->index % 3 === 1,
                                'bg-mk-butter' => $loop->index % 3 === 2,
                            ])>
                                <i class="{{ $item['icon'] }} text-mk-rose-dark" aria-hidden="true"></i>
                                <span>{{ $item['title'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <button type="button" x-on:click="replay()" class="mk-hand mt-3.5 inline-flex motion-reduce:hidden min-h-11 items-center gap-2 rounded-full px-3.5 text-[1.4rem] text-mk-rose-dark transition hover:bg-mk-blush focus-visible:outline focus-visible:outline-[3px] focus-visible:outline-mk-rose active:scale-95">
                    <svg class="h-[18px] w-[18px] fill-mk-petal" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2C7 6 5 11 7 16c1 3 3 5 5 6 2-1 4-3 5-6 2-5 0-10-5-14z" /></svg>
                    {{ __('scatter the petals again') }}
                </button>
            </div>

            <div class="relative flex min-w-0 flex-[1_1_400px] justify-center pb-32 pt-5" aria-hidden="true">
                {{-- Wedding arch behind the phone; the admin's hero photo fills it when there is one. --}}
                <div class="absolute top-0 h-[37.5rem] w-[21.25rem] max-w-full overflow-hidden rounded-[999px_999px_2rem_2rem] border-2 border-dashed border-[#ecaaa7] bg-mk-blush">
                    @if ($hero['image'])
                        <img src="{{ $hero['image'] }}" alt="" width="680" height="1200" class="h-full w-full object-cover" fetchpriority="high">
                    @endif
                </div>

                <div class="relative w-[16.4rem] -rotate-3 rounded-[2.5rem] border-[10px] border-mk-ink bg-mk-ink shadow-[0_30px_50px_-30px_rgb(58_42_46/0.6)]">
                    <div class="relative flex h-[31.9rem] flex-col items-center justify-center overflow-hidden rounded-[1.9rem] bg-[#fffaf5] px-5 py-7 text-center">
                        <div class="absolute inset-3 rounded-[1.4rem] border-[1.5px] border-[#e9b8b4]"></div>
                        <p class="text-xs text-mk-rose-dark">{{ __('Wedding') }}</p>
                        <p class="mk-hand mt-1.5 text-[3.25rem] leading-[0.95] text-mk-ink">Raka<br><span class="text-3xl text-mk-petal">&amp;</span><br>Sinta</p>
                        <p class="mt-3.5 text-xs text-mk-soft">{{ $sampleDate }}</p>
                        <div class="mt-8 w-full">
                            <p class="text-[11px] text-mk-soft">{{ __('Dear') }}</p>
                            <p class="mk-serif mt-1 inline-block rounded-lg bg-mk-blush px-2.5 py-0.5 text-[1.4rem] text-mk-ink">{{ __('Mr. Hendra') }}</p>
                            <span class="mx-auto mt-4 block w-max rounded-full bg-mk-rose px-5 py-2.5 text-xs font-semibold text-white">{{ __('Open Invitation') }}</span>
                        </div>
                    </div>
                </div>

                @if ($freeGuests)
                    <div class="mk-pop absolute right-[6%] top-9 flex h-[6.5rem] w-[6.5rem] rotate-12 flex-col items-center justify-center rounded-full bg-mk-rose text-center text-white shadow-[0_0_0_6px_#fbf6ef,0_0_0_8px_#b04a57]">
                        <span class="mk-hand text-[1.65rem] leading-[0.9]">{{ __('free') }}</span>
                        <span class="text-xs font-semibold">{{ __('for :count guests', ['count' => Number::format($freeGuests)]) }}</span>
                    </div>
                @endif

                <p class="mk-hand absolute bottom-[16rem] right-0 z-10 hidden w-[8.5rem] -rotate-6 rounded-xl bg-mk-cream/95 px-2 py-1 text-[1.4rem] leading-[1.05] text-mk-rose-dark sm:block lg:-right-12">{{ __('their name shows up here!') }}</p>
                <svg class="absolute bottom-[13.2rem] right-[6.5rem] z-10 hidden h-11 w-[3.75rem] sm:block lg:right-[3.5rem]" viewBox="0 0 60 44" fill="none" stroke="#8e3a46" stroke-width="2.2" stroke-linecap="round"><path d="M56 4C46 26 30 36 6 38" /><path d="M14 30L6 38l10 4" /></svg>

                <div class="absolute bottom-0 left-0 w-60 rotate-2 rounded-[18px_18px_18px_4px] border-2 border-mk-ink bg-white px-4 py-3.5 shadow-[4px_4px_0_#3a2a2e]">
                    <p class="text-[11px] font-semibold text-mk-soft">{{ __('WhatsApp message') }}</p>
                    <p class="mt-1.5 text-[13px] leading-normal text-mk-ink">{{ __('Mr. Hendra, we would be honoured to have you at the wedding of Raka and Sinta.') }}</p>
                    <p class="mt-1.5 break-all text-xs text-mk-rose underline">{{ $sampleLink }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Live demo: the focal point and the only dark block. A real template scrolls to the part each item names. --}}
    @if ($demoTemplate)
        <section id="demo" class="mk-scallop scroll-mt-16 bg-mk-wine px-4 pb-20 pt-24 text-white sm:px-6 sm:pb-24" style="--mk-scallop: #fbf6ef"
            x-data="mkDemo(@js($demoOptions), @js($demoTemplate->slug))">
            <div class="mx-auto grid max-w-6xl items-center gap-12 lg:grid-cols-[1fr_auto] lg:gap-20">
                <div>
                    @if (filled($demo['eyebrow']))
                        <p class="mk-eyebrow mk-eyebrow--light">{{ $demo['eyebrow'] }}</p>
                    @endif
                    <h2 class="mk-serif mk-em-light mt-2 text-[2rem] leading-[1.12] sm:text-[2.6rem]">{!! $em($demo['heading']) !!}</h2>
                    @if (filled($demo['subtitle']))
                        <p class="mt-4 max-w-xl text-[1.05rem] leading-relaxed text-white/90">{{ $demo['subtitle'] }}</p>
                    @endif

                    @if ($demo['items'] !== [])
                        {{-- Phones get compact chips so the phone frame stays in view right below them. --}}
                        <ul class="mt-8 grid grid-cols-2 gap-2.5">
                            @foreach ($demo['items'] as $item)
                                <li>
                                    <button type="button" x-on:click="go(@js($item['section']))"
                                        x-bind:disabled="! has(@js($item['section']))"
                                        x-bind:aria-pressed="(active === @js($item['section'])).toString()"
                                        x-bind:class="active === @js($item['section']) ? 'border-mk-blush bg-mk-blush text-mk-ink' : 'border-dashed border-mk-blush-text/45 text-white hover:bg-white/10'"
                                        class="flex min-h-11 w-full items-start gap-3 rounded-[18px] border-2 px-3.5 py-2.5 text-left text-sm transition focus-visible:outline focus-visible:outline-[3px] focus-visible:outline-offset-2 focus-visible:outline-mk-blush-text disabled:cursor-not-allowed disabled:opacity-50 lg:px-4 lg:py-3 lg:text-[15px]">
                                        <i class="{{ $item['icon'] }} mt-1 w-5 shrink-0 text-center" aria-hidden="true"></i>
                                        <span>
                                            <span class="block font-semibold">{{ $item['title'] }}</span>
                                            @if (filled($item['description'] ?? null))
                                                <span class="mt-0.5 hidden text-[13px] leading-normal opacity-90 lg:block">{{ $item['description'] }}</span>
                                            @endif
                                            <span x-show="loaded && ! has(@js($item['section']))" x-cloak class="mt-0.5 block text-xs">{{ __('Not in this design (:section)', ['section' => $sectionLabels[$item['section']] ?? $item['section']]) }}</span>
                                        </span>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="relative mx-auto w-full max-w-[18.5rem] lg:w-[18.5rem]">
                    <svg class="absolute -left-9 top-10 h-[30px] w-[30px] -rotate-[15deg] fill-mk-petal" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $heart }}" /></svg>
                    <svg class="absolute -right-7 bottom-28 h-5 w-5 rotate-[18deg] fill-mk-blush-text" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $heart }}" /></svg>
                    {{-- Phone frame; the iframe is the bare template preview (?embed=1). --}}
                    <div class="rounded-[2.6rem] border-[10px] border-[#1f1417] bg-[#1f1417] shadow-[0_40px_80px_-40px_rgb(0_0_0/0.7)]">
                        {{-- The page renders at a real phone's width and is scaled down, so the demo looks as it does on a phone. --}}
                        <div class="relative h-[34rem] overflow-hidden rounded-[2rem] bg-[#fffaf5] sm:h-[35rem]"
                            x-init="new ResizeObserver(([entry]) => { const scale = entry.contentRect.width / 390; $refs.frame.style.transform = `scale(${scale})`; $refs.frame.style.height = `${entry.contentRect.height / scale}px`; }).observe($el)">
                            <iframe x-ref="frame" src="{{ route('templates.preview', ['template' => $demoTemplate, 'embed' => 1]) }}"
                                x-on:load="ready()" title="{{ __('Live invitation demo') }}" loading="lazy"
                                width="390" height="770" class="block max-w-none origin-top-left"></iframe>
                            <p x-show="! loaded" class="absolute inset-0 flex items-center justify-center text-sm text-mk-soft">{{ __('Loading the invitation...') }}</p>
                        </div>
                    </div>

                    <div class="mt-5 flex items-end gap-3">
                        <div class="min-w-0 flex-1">
                            <label for="mk-demo-template" class="block text-xs text-white/90">{{ __('Design') }}</label>
                            <select id="mk-demo-template" x-model="slug" x-on:change="switchTo()" class="mt-1 block w-full rounded-full border-2 border-mk-blush-text/45 bg-white/10 py-2.5 pl-4 pr-9 text-sm text-white focus:border-mk-blush-text focus:ring-mk-blush-text">
                                @foreach ($demoOptions as $option)
                                    <option value="{{ $option['slug'] }}" class="text-mk-ink">{{ $option['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <a x-bind:href="current().full" href="{{ route('templates.preview', $demoTemplate) }}" target="_blank" rel="noopener"
                            class="inline-flex h-11 shrink-0 items-center gap-2 rounded-full px-3 text-sm text-white underline-offset-4 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-mk-blush-text">
                            {{ __('Full screen') }} <i class="fa-solid fa-arrow-up-right-from-square text-xs" aria-hidden="true"></i>
                            <span class="sr-only">({{ __('opens in a new tab') }})</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- Template catalogue: taped polaroids, filtered by category. --}}
    @if ($templates->isNotEmpty())
        <section id="templates" class="mk-scallop scroll-mt-16 px-4 pb-20 pt-24 sm:px-6" style="--mk-scallop: {{ $demoTemplate ? '#4a2b33' : '#fbf6ef' }}" x-data="{ category: 'all', all: false }">
            <div class="mx-auto max-w-6xl">
                <div class="grid gap-6 lg:grid-cols-[1fr_auto] lg:items-end">
                    <div class="max-w-xl">
                        @if (filled($content['templates']['eyebrow']))
                            <p class="mk-eyebrow">{{ $content['templates']['eyebrow'] }}</p>
                        @endif
                        <h2 class="mk-serif mt-2 text-[2rem] leading-[1.12] text-mk-ink sm:text-[2.6rem]">{!! $em($content['templates']['heading']) !!}</h2>
                        @if (filled($content['templates']['subtitle']))
                            <p class="mt-3 text-[1.05rem] leading-relaxed text-mk-soft">{{ $content['templates']['subtitle'] }}</p>
                        @endif
                    </div>

                    @if ($categories->count() > 1)
                        <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('Filter by category') }}">
                            @foreach ([['all', __('All')], ...$categories->map(fn ($category): array => [$category->slug, $category->name])] as [$slug, $name])
                                <button type="button" x-on:click="category = @js($slug)" x-bind:aria-pressed="(category === @js($slug)).toString()"
                                    x-bind:class="category === @js($slug) ? 'border-mk-ink bg-mk-ink text-white' : 'border-mk-line bg-white text-mk-ink hover:border-mk-petal'"
                                    class="mk-wig h-11 rounded-full border-2 px-[18px] text-[15px] font-semibold focus-visible:outline focus-visible:outline-[3px] focus-visible:outline-offset-2 focus-visible:outline-mk-rose">{{ $name }}</button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="mt-12 grid grid-cols-2 gap-x-5 gap-y-11 sm:grid-cols-3 lg:grid-cols-5 lg:gap-x-7">
                    @foreach ($templates as $template)
                        <div x-show="(category === 'all' || category === @js($categoryOf($template))) && (all || category !== 'all' || {{ $loop->index }} < 10)" x-transition.opacity>
                            <x-template-card :template="$template" compact style="--mk-tilt: {{ $tilts[$loop->index % count($tilts)] }}deg" />
                        </div>
                    @endforeach
                </div>

                @if ($templates->count() > 10 && filled($content['templates']['link_label']))
                    <div class="mt-12 text-center" x-show="category === 'all'">
                        <button type="button" x-on:click="all = ! all" class="mk-wig h-11 rounded-full border-2 border-mk-ink bg-white px-6 text-[15px] font-semibold text-mk-ink shadow-[0_3px_0_#3a2a2e] hover:bg-mk-blush">
                            <span x-text="all ? @js(__('Show fewer')) : @js($content['templates']['link_label'])">{{ $content['templates']['link_label'] }}</span>
                        </button>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- How it works: tilted cards like notes on a table; the numbers alternate rose and leaf green. --}}
    @if ($steps['items'] !== [])
        <section id="how-it-works" class="mk-scallop scroll-mt-16 bg-mk-blush px-4 pb-20 pt-24 sm:px-6" style="--mk-scallop: #fbf6ef">
            <div class="mx-auto max-w-6xl">
                <div class="mx-auto max-w-2xl text-center">
                    @if (filled($steps['eyebrow']))
                        <p class="mk-eyebrow !text-mk-rose-dark [transform-origin:center]">{{ $steps['eyebrow'] }}</p>
                    @endif
                    <h2 class="mk-serif mt-2 text-[2rem] leading-[1.12] text-mk-ink sm:text-[2.6rem]">{!! $em($steps['heading']) !!}</h2>
                </div>

                <ol @class([
                    'mt-14 grid gap-7 sm:grid-cols-2',
                    'lg:grid-cols-4' => count($steps['items']) === 4,
                    'lg:grid-cols-3' => count($steps['items']) !== 4,
                ])>
                    @foreach ($steps['items'] as $index => $step)
                        <li class="rounded-3xl border-2 border-mk-ink bg-white p-6 shadow-[5px_5px_0_#3a2a2e]" style="transform: rotate({{ [-1.5, 1, -1, 1.5][$index % 4] }}deg)">
                            <div class="flex items-center justify-between gap-3">
                                <span @class(['mk-serif inline-flex h-[3.25rem] w-[3.25rem] items-center justify-center rounded-full text-2xl text-white', 'bg-mk-rose' => $index % 2 === 0, 'bg-mk-leaf' => $index % 2 === 1])>{{ $index + 1 }}</span>
                                <i class="{{ $step['icon'] }} text-lg text-mk-petal" aria-hidden="true"></i>
                            </div>
                            <h3 class="mk-serif mt-4 text-[1.3rem] text-mk-ink">{{ $step['title'] }}</h3>
                            @if (filled($step['description'] ?? null))
                                <p class="mt-1.5 text-[15px] leading-relaxed text-mk-soft">{{ $step['description'] }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>

                @if (filled($steps['subtitle']))
                    <p class="mk-hand mt-9 text-center text-[1.65rem] text-mk-rose-dark">{{ $steps['subtitle'] }}</p>
                @endif
            </div>
        </section>
    @endif

    {{-- Features: one card per moment (before the day, on the day, from the guests), each its own colour. --}}
    @if ($featureItems !== [])
        <section id="features" class="mk-scallop scroll-mt-16 px-4 pb-14 pt-24 sm:px-6" style="--mk-scallop: {{ $steps['items'] !== [] ? '#fbe3df' : '#fbf6ef' }}">
            <div class="mx-auto max-w-6xl">
                <div class="max-w-2xl">
                    @if (filled($content['features']['eyebrow']))
                        <p class="mk-eyebrow">{{ $content['features']['eyebrow'] }}</p>
                    @endif
                    <h2 class="mk-serif mt-2 text-[2rem] leading-[1.12] text-mk-ink sm:text-[2.6rem]">{!! $em($content['features']['heading']) !!}</h2>
                    @if (filled($content['features']['subtitle']))
                        <p class="mt-3 text-[1.05rem] leading-relaxed text-mk-soft">{{ $content['features']['subtitle'] }}</p>
                    @endif
                </div>

                <div class="mt-11 grid items-start gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($featureGroups as $moment => $items)
                        @php($style = $groupStyles[$moment])
                        <div class="rounded-[28px] p-7 {{ $style['card'] }}">
                            <h3 class="mk-hand text-[1.9rem] leading-tight {{ $style['title'] }}">{{ __($moments[$moment]) }}</h3>
                            <ul class="mt-3">
                                @foreach ($items as $feature)
                                    <li class="flex items-start gap-3 border-t-[1.5px] border-dashed py-3 {{ $style['line'] }}">
                                        <i class="{{ $feature['icon'] }} mt-1 w-5 shrink-0 text-center text-mk-rose-dark" aria-hidden="true"></i>
                                        <div>
                                            <p class="font-bold text-mk-ink">{{ $feature['title'] }}</p>
                                            @if (filled($feature['description'] ?? null))
                                                <p class="mt-1 text-[15px] leading-normal {{ $style['text'] }}">{{ $feature['description'] }}</p>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Pricing (plans and prices from the database): a comparison table on wide screens, cards below. --}}
    @if ($plans->isNotEmpty())
        <section id="pricing" class="scroll-mt-16 px-4 pb-24 pt-10 sm:px-6">
            <div class="mx-auto max-w-6xl">
                <div class="max-w-2xl">
                    @if (filled($content['pricing']['eyebrow']))
                        <p class="mk-eyebrow">{{ $content['pricing']['eyebrow'] }}</p>
                    @endif
                    <h2 class="mk-serif mt-2 text-[2rem] leading-[1.12] text-mk-ink sm:text-[2.6rem]">{!! $em($content['pricing']['heading']) !!}</h2>
                    @if (filled($content['pricing']['subtitle']))
                        <p class="mt-3 text-[1.05rem] leading-relaxed text-mk-soft">{{ $content['pricing']['subtitle'] }}</p>
                    @endif
                </div>

                <div class="mt-10 hidden overflow-hidden rounded-[28px] border-2 border-mk-ink bg-white shadow-[6px_6px_0_#3a2a2e] lg:block">
                    <table class="w-full table-fixed border-collapse text-[15px]">
                        <caption class="sr-only">{{ __('Plan comparison') }}</caption>
                        <colgroup>
                            <col class="w-[22%]">
                            @foreach ($plans as $plan)
                                <col @class(['bg-mk-blush' => $plan->is_highlighted])>
                            @endforeach
                        </colgroup>
                        {{-- Name, price and button sit in their own rows so they line up across plans. --}}
                        <thead>
                            <tr class="align-top">
                                <td></td>
                                @foreach ($plans as $plan)
                                    <th scope="col" class="px-5 pt-6 text-left font-normal">
                                        <span class="flex flex-wrap items-center gap-2">
                                            <span class="mk-serif text-xl text-mk-ink">{{ $plan->name }}</span>
                                            @if ($plan->is_highlighted)
                                                <span class="mk-hand inline-block -rotate-6 rounded-full bg-mk-rose px-2.5 text-lg leading-snug text-white">{{ __('popular') }}</span>
                                            @endif
                                        </span>
                                        @if ($plan->description)
                                            <span class="mt-1 block text-sm text-mk-soft">{{ $plan->description }}</span>
                                        @endif
                                    </th>
                                @endforeach
                            </tr>
                            <tr class="align-top">
                                <td></td>
                                @foreach ($plans as $plan)
                                    <td class="px-5">@include('marketing.partials.plan-price', ['plan' => $plan, 'compact' => true])</td>
                                @endforeach
                            </tr>
                            <tr>
                                <td></td>
                                @foreach ($plans as $plan)
                                    <td class="px-5 pb-6 pt-3">
                                        <a href="{{ route('register') }}" @class([
                                            'mk-wig inline-flex h-[46px] w-full items-center justify-center rounded-full text-[15px] font-semibold',
                                            'bg-mk-rose text-white shadow-[0_3px_0_#8e3a46] hover:bg-mk-rose-dark' => $plan->is_highlighted,
                                            'border-2 border-mk-ink text-mk-ink hover:bg-mk-blush' => ! $plan->is_highlighted,
                                        ])>{{ $plan->is_free ? __('Get started for free') : __('Choose :plan', ['plan' => $plan->name]) }}</a>
                                    </td>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($featureRows as $feature)
                                <tr class="border-t-[1.5px] border-dashed border-mk-line">
                                    <th scope="row" class="py-3.5 pl-6 pr-4 text-left font-medium text-mk-ink">
                                        {{ __($features[$feature]['label']) }}
                                        @if ($features[$feature]['coming_soon'] ?? false)
                                            <span class="ml-1 whitespace-nowrap rounded-full border-[1.5px] border-dashed border-mk-rose px-2 py-0.5 text-xs font-normal text-mk-rose-dark">{{ __('Coming soon') }}</span>
                                        @endif
                                    </th>
                                    @foreach ($plans as $plan)
                                        @php($value = $planFeatures[$plan->id][$feature] ?? false)
                                        <td class="px-5 py-3.5 text-mk-ink">
                                            @if ($value === false)
                                                <i class="fa-solid fa-minus text-xs text-mk-soft/60" aria-hidden="true"></i><span class="sr-only">{{ __('Not included') }}</span>
                                            @elseif ($features[$feature]['type'] === 'limit')
                                                <span class="font-semibold">{{ $value === null ? __('Unlimited') : Number::format($value) }}</span>
                                            @else
                                                <i class="fa-solid fa-heart text-mk-rose" aria-hidden="true"></i><span class="sr-only">{{ __('Included') }}</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-10 grid gap-6 md:grid-cols-2 lg:hidden">
                    @foreach ($plans as $plan)
                        <article @class([
                            'flex flex-col rounded-[24px] border-2 border-mk-ink p-6 shadow-[5px_5px_0_#3a2a2e]',
                            'bg-mk-blush' => $plan->is_highlighted,
                            'bg-white' => ! $plan->is_highlighted,
                        ])>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="mk-serif text-xl text-mk-ink">{{ $plan->name }}</h3>
                                @if ($plan->is_highlighted)
                                    <span class="mk-hand inline-block -rotate-6 rounded-full bg-mk-rose px-2.5 text-lg leading-snug text-white">{{ __('popular') }}</span>
                                @endif
                            </div>
                            @if ($plan->description)
                                <p class="mt-1 text-sm text-mk-soft">{{ $plan->description }}</p>
                            @endif
                            @include('marketing.partials.plan-price', ['plan' => $plan])
                            <ul class="mt-5 flex-1 space-y-2 border-t-[1.5px] border-dashed border-mk-line pt-5 text-[15px] text-mk-soft">
                                @foreach ($planFeatures[$plan->id] as $feature => $value)
                                    @continue($value === false || ! isset($features[$feature]))
                                    <li class="flex items-start gap-2.5">
                                        <i class="fa-solid fa-heart mt-1.5 text-xs text-mk-rose" aria-hidden="true"></i>
                                        <span>
                                            @if ($features[$feature]['type'] === 'limit')
                                                <span class="font-semibold text-mk-ink">{{ $value === null ? __('Unlimited') : Number::format($value) }}</span>
                                            @endif
                                            {{ __($features[$feature]['label']) }}
                                            @if ($features[$feature]['coming_soon'] ?? false)
                                                <span class="ml-1 whitespace-nowrap rounded-full border-[1.5px] border-dashed border-mk-rose px-2 py-0.5 text-xs text-mk-rose-dark">{{ __('Coming soon') }}</span>
                                            @endif
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                            <a href="{{ route('register') }}" @class([
                                'mk-wig mt-6 inline-flex h-[46px] items-center justify-center rounded-full text-[15px] font-semibold',
                                'bg-mk-rose text-white shadow-[0_3px_0_#8e3a46] hover:bg-mk-rose-dark' => $plan->is_highlighted,
                                'border-2 border-mk-ink bg-white text-mk-ink hover:bg-mk-blush' => ! $plan->is_highlighted,
                            ])>{{ $plan->is_free ? __('Get started for free') : __('Choose :plan', ['plan' => $plan->name]) }}</a>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- FAQ (hidden when the admin removes every question). --}}
    @if ($content['faq']['items'] !== [])
        <section id="faq" class="mk-scallop scroll-mt-16 bg-mk-sage px-4 pb-20 pt-24 sm:px-6" style="--mk-scallop: #fbf6ef">
            <div class="mx-auto grid max-w-6xl gap-10 lg:grid-cols-[0.8fr_1.2fr] lg:gap-14">
                <div>
                    @if (filled($content['faq']['eyebrow']))
                        <p class="mk-eyebrow !text-mk-sage-ink">{{ $content['faq']['eyebrow'] }}</p>
                    @endif
                    <h2 class="mk-serif mt-2 text-[2rem] leading-[1.12] text-mk-ink sm:text-[2.6rem]">{!! $em($content['faq']['heading']) !!}</h2>
                    @if (filled($content['contact']['email']))
                        <p class="mt-4 text-[#4a4a40]">{{ __('Still have a question?') }} <a href="mailto:{{ $content['contact']['email'] }}" class="font-semibold text-mk-rose-dark underline-offset-4 hover:underline">{{ $content['contact']['email'] }}</a></p>
                    @endif
                </div>
                <div class="flex flex-col gap-3">
                    @foreach ($content['faq']['items'] as $item)
                        <details class="group rounded-[20px] border-2 border-mk-ink bg-white px-5 py-4">
                            <summary class="flex list-none items-center justify-between gap-4 rounded-lg text-[17px] font-semibold text-mk-ink focus-visible:outline focus-visible:outline-[3px] focus-visible:outline-offset-4 focus-visible:outline-mk-rose [&::-webkit-details-marker]:hidden">
                                {{ $item['question'] }}
                                <span class="mk-tog inline-flex h-8 w-8 flex-none items-center justify-center rounded-full bg-mk-blush text-xl text-mk-rose-dark transition-transform" aria-hidden="true">+</span>
                            </summary>
                            <p class="mt-2.5 whitespace-pre-line pr-10 leading-relaxed text-mk-soft">{{ $item['answer'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Closing: an envelope sealed with a wax heart. --}}
    <section class="mk-scallop relative overflow-hidden px-4 pb-24 pt-28 sm:px-6" style="--mk-scallop: {{ $content['faq']['items'] !== [] ? '#e7ecdf' : '#fbf6ef' }}">
        @if ($cta['image'])
            <img src="{{ $cta['image'] }}" alt="" width="1600" height="900" class="absolute inset-0 h-full w-full object-cover" loading="lazy">
            <div class="absolute inset-0 bg-mk-cream/75"></div>
        @endif

        <div class="relative mx-auto max-w-2xl overflow-hidden rounded-3xl border-2 border-mk-ink bg-white shadow-[8px_8px_0_#3a2a2e]">
            <div class="h-[120px] bg-mk-blush [clip-path:polygon(0_0,100%_0,50%_100%)]" aria-hidden="true"></div>
            <div class="absolute left-1/2 top-[82px] flex h-[76px] w-[76px] -translate-x-1/2 items-center justify-center rounded-full bg-mk-rose shadow-[0_0_0_5px_#fff,0_0_0_7px_#b04a57]" aria-hidden="true">
                <svg class="h-[34px] w-[34px] fill-white" viewBox="0 0 24 24"><path d="{{ $heart }}" /></svg>
            </div>
            <div class="px-6 pb-12 pt-14 text-center sm:px-10">
                @if (filled($cta['eyebrow']))
                    <p class="mk-hand text-[2rem] text-mk-rose">{{ $cta['eyebrow'] }}</p>
                @endif
                <h2 class="mk-serif mt-2 text-[2rem] leading-[1.12] text-mk-ink sm:text-[2.6rem]">{!! $em($cta['heading']) !!}</h2>
                @if (filled($cta['text']))
                    <p class="mx-auto mt-4 max-w-md text-[1.05rem] leading-relaxed text-mk-soft">{{ $cta['text'] }}</p>
                @endif
                <a href="{{ route('register') }}" class="mk-wig mt-8 inline-flex h-[3.4rem] items-center rounded-full bg-mk-rose px-9 text-[17px] font-semibold text-white shadow-[0_4px_0_#8e3a46] hover:bg-mk-rose-dark">{{ $cta['button_label'] }}</a>
            </div>
        </div>
    </section>
</x-layouts.marketing>
