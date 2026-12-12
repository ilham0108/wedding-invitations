@include('invitation.partials.notice-page', [
    'eyebrow' => __('the celebration is over'),
    'heading' => __('This invitation has expired.'),
    'message' => __('The event ":title" is no longer available. Thank you for celebrating with us.', ['title' => $title]),
])
