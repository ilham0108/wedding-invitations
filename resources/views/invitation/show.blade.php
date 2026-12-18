<x-layouts.invitation :invitation="$invitation" :static="$static ?? false" :loader="$loader ?? ! ($embedded ?? false)" :cover-lock="$coverLock ?? true" :track="$track ?? null" :preview-bar="isset($previewLabel)">
    @isset($previewLabel)
        {{-- Exactly 40px tall: invitation.css shortens screen-tall sections by that much while it shows. --}}
        {{-- Invitefully's own bar, not the template's: cream with the dashed line of the app. Stays 40px tall (designs such as Mocha Glass leave room for it). --}}
        <div class="inv-preview-bar sticky top-0 z-[200] flex h-10 items-center justify-between gap-3 border-b-2 border-dashed border-mk-line bg-mk-cream px-3 font-sans text-xs text-mk-ink">
            <span class="truncate font-semibold"><i class="fa-regular fa-eye mr-1.5 text-mk-rose-dark" aria-hidden="true"></i>{{ $previewLabel }}</span>
            <span class="flex shrink-0 gap-2">
                @isset($backUrl)
                    <a href="{{ $backUrl }}" class="inline-flex h-7 items-center rounded-full border-2 border-mk-ink bg-white px-3 font-semibold hover:bg-mk-blush">{{ __('Back to editor') }}</a>
                @endisset
                @isset($useTemplateUrl)
                    <a href="{{ $useTemplateUrl }}" class="inline-flex h-7 items-center rounded-full bg-mk-rose px-3 font-semibold text-white shadow-[0_2px_0_#8e3a46] hover:bg-mk-rose-dark">{{ __('Use Template') }}</a>
                @endisset
            </span>
        </div>
    @endisset

    @if ($invitation->pageView)
        @include($invitation->pageView, ['showBranding' => $showBranding ?? true])
    @else
        {{-- On wide screens the decoration's desktop layout narrows the page to a column (see invitation.css). --}}
        <div class="inv-page inv-page--{{ $invitation->decoration['desktop_layout'] }}">
            @if ($invitation->decoration['desktop_layout'] !== 'full')
                @include('invitation.partials.desktop-aside', ['layout' => $invitation->decoration['desktop_layout']])
            @endif

            <div class="inv-page__column">
                @include('invitation.partials.scroll-backdrop', ['class' => 'inv-backdrop--page'])

                <main data-inv-pages>
                    @forelse ($invitation->sections as $section)
                        @include('invitation.partials.section')
                    @empty
                        <div class="flex min-h-screen items-center justify-center p-8 text-center">
                            <p class="inv-muted">{{ __('This invitation has no visible sections yet.') }}</p>
                        </div>
                    @endforelse
                </main>

                @php($credits = app(\App\Services\Invitation\DesignRegistry::class)->credits($invitation->design))
                @if (($showBranding ?? true) || $credits !== [])
                    <footer class="space-y-1 py-8 text-center text-xs inv-muted" data-inv-branding>
                        @if ($showBranding ?? true)
                            <p>@include('invitation.partials.made-with')</p>
                        @endif
                        {{-- Required by the license of the design's stock images, so it stays on every plan. --}}
                        @if ($credits !== [])
                            <p data-inv-credits>{{ __('Images:') }}
                                @foreach ($credits as $credit)
                                    <a href="{{ $credit['url'] }}" class="underline underline-offset-2" target="_blank" rel="noopener">{{ $credit['label'] }}</a>@unless ($loop->last), @endunless
                                @endforeach
                            </p>
                        @endif
                    </footer>
                @endif
            </div>
        </div>

        @include('invitation.partials.nav')
    @endif

    @if ($invitation->music || isset($story))
        <div class="inv-fabs">
            {{-- Top to bottom: Instagram Story, music. --}}
            @isset($story)
                @include('invitation.partials.story-share')
            @endisset
            @include('invitation.partials.music', ['autoplay' => ! ($embedded ?? false)])
        </div>
    @endif
</x-layouts.invitation>
