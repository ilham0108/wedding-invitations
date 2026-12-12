@include('invitation.partials.notice-page', [
    'eyebrow' => __('not open yet'),
    'heading' => __('This invitation is currently unavailable.'),
    'message' => __('Please check back later or contact the hosts of ":title".', ['title' => $title]),
])
