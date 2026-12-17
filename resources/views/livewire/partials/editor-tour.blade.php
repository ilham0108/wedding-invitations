{{--
    Editor tour (resources/js/onboarding.js): five tooltips that light up a part of the editor ([data-tour] targets).
    Starts by itself until the user has closed or finished it once; the help menu starts it again ("start-editor-tour").
    "panel" is the phone panel shown for the step (the editor shows one panel at a time below lg).
--}}
@php
    $tourSteps = [
        ['target' => 'sections', 'panel' => 'sections', 'title' => __('The sections'), 'text' => __('Your invitation is made of sections. Click one to edit it, drag the handle to reorder, or add a new one.')],
        ['target' => 'preview', 'panel' => 'preview', 'title' => __('Live preview'), 'text' => __('This is what your guests see. Every change shows here right away. Try the tablet and desktop views too.')],
        ['target' => 'panel', 'panel' => 'edit', 'title' => __('Edit the section'), 'text' => __('Fill in the text, photos and look of the section you picked. Everything saves automatically.')],
        ['target' => 'tabs', 'panel' => 'edit', 'title' => $canCustomizeTheme ? __('Theme, music, settings') : __('Music and settings'), 'text' => $canCustomizeTheme
            ? __('Change colours and fonts, pick background music, and set the title shown when the link is shared.')
            : __('Pick background music and set the title shown when the link is shared.')],
        ['target' => 'publish', 'panel' => 'preview', 'title' => __('Publish'), 'text' => __('When it is ready, publish it. Then send the link to your guests from the Guests page.')],
    ];
@endphp

@include('partials.tour', ['factory' => 'editorTour', 'startEvent' => 'start-editor-tour', 'autoStart' => $tourAutoStart, 'seenUrl' => route('dashboard.onboarding.seen', 'editor'), 'steps' => $tourSteps])
