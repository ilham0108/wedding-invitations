{{--
    Loading screen while the invitation's pictures and fonts load (resources/js/page-loader.js). Shown only once
    JavaScript runs (html.inv-loading, set in the layout's head), so a page without it is never covered.
--}}
<div class="inv-loader" data-inv-loader role="status" aria-live="polite">
    <span class="inv-loader__spinner" aria-hidden="true"></span>
    <span class="inv-loader__label">{{ __('Preparing the invitation…') }}</span>
    <span class="inv-loader__progress" data-inv-loader-progress>0%</span>
</div>
