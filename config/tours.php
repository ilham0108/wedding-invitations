<?php

/*
|--------------------------------------------------------------------------
| Page guides
|--------------------------------------------------------------------------
|
| Tooltip tours for the important pages (resources/views/partials/page-tour.blade.php, resources/js/onboarding.js).
| The app layout shows the tour of the current route: it starts by itself until the user closes or finishes it once
| (users.tours_seen), then from the help menu. Each step lights up the element marked data-tour="{target}"; steps
| whose element is not on the page (an empty list, a plan without the feature) are skipped. "panel": the phone panel
| a page with panels (the template builder) shows for the step. Texts are English source strings, translated in
| lang/id.json. The dashboard welcome and the invitation editor tour have their own guides.
|
*/

return [
    'invitations' => [
        'route' => 'dashboard.invitations.index',
        'steps' => [
            ['target' => 'create-invitation', 'title' => 'Start a new invitation', 'text' => 'Pick a template, fill in the names and the date, and your invitation is ready to edit.'],
            ['target' => 'invitation-card', 'title' => 'Your invitations', 'text' => 'Each card shows the status: a draft is only visible to you, a published invitation can be opened by your guests.'],
            ['target' => 'invitation-actions', 'title' => 'What you can do', 'text' => 'Edit the content, manage the guests, preview it as a guest sees it, make an Instagram story, or open the live link.'],
        ],
    ],
    'guests' => [
        'route' => 'dashboard.guests.index',
        'steps' => [
            ['target' => 'invitation-picker', 'title' => 'Pick the invitation', 'text' => 'Guests belong to one invitation. Switch here when you have more than one.'],
            ['target' => 'guest-import', 'title' => 'Import from Excel', 'text' => 'Download the template, fill in names and WhatsApp numbers, and upload it. You check the list before anything is saved.'],
            ['target' => 'add-guest', 'title' => 'Add a guest', 'text' => 'Add guests one by one. Each guest gets a personal link with their name on the cover.'],
            ['target' => 'guest-table', 'title' => 'Send the invitations', 'text' => 'Copy a guest\'s personal link, or tick several guests and send them all through WhatsApp at once.'],
            ['target' => 'guest-groups', 'title' => 'Groups', 'text' => 'Sort guests into groups such as family or office friends, to filter and send per group.'],
        ],
    ],
    'whatsapp' => [
        'route' => 'dashboard.whatsapp.index',
        'steps' => [
            ['target' => 'wa-connection', 'title' => 'Your WhatsApp number', 'text' => 'Connect your own number so guests receive the invitation from you. Without it, messages go out from the platform number.'],
            ['target' => 'wa-usage', 'title' => 'Message allowance', 'text' => 'Messages sent from the platform number count towards your plan\'s monthly limit.'],
            ['target' => 'wa-templates', 'title' => 'Message templates', 'text' => 'Write the message once, with each guest\'s name and personal link filled in automatically.'],
            ['target' => 'wa-new-campaign', 'title' => 'Send a campaign', 'text' => 'Choose the guests and the message, then send now or schedule it. You can follow every message here.'],
        ],
    ],
    'rsvp' => [
        'route' => 'dashboard.rsvp.index',
        'steps' => [
            ['target' => 'invitation-picker', 'title' => 'Pick the invitation', 'text' => 'Answers and wishes are kept per invitation.'],
            ['target' => 'rsvp-tabs', 'title' => 'Responses and guestbook', 'text' => 'Responses lists who is coming and how many. The guestbook holds the wishes your guests wrote.'],
            ['target' => 'rsvp-content', 'title' => 'Check the answers', 'text' => 'Wishes wait for your approval before they show on the invitation, unless you switch on auto-approve.'],
        ],
    ],
    'analytics' => [
        'route' => 'dashboard.analytics.index',
        'steps' => [
            ['target' => 'analytics-period', 'title' => 'Choose the period', 'text' => 'See the last 7, 30 or 90 days, or everything since the invitation was made.'],
            ['target' => 'analytics-figures', 'title' => 'The figures', 'text' => 'How many times the invitation was opened, by how many visitors, and how many answered the RSVP or tapped the map, WhatsApp and gift buttons.'],
            ['target' => 'analytics-charts', 'title' => 'Day by day', 'text' => 'Point at a column to see that day\'s number, or open the table under the chart.'],
        ],
    ],
    'subscription' => [
        'route' => 'dashboard.subscription.index',
        'steps' => [
            ['target' => 'sub-current', 'title' => 'Your plan', 'text' => 'The plan you are on and until when it runs.'],
            ['target' => 'sub-usage', 'title' => 'What you have used', 'text' => 'Invitations, guests and WhatsApp messages against the limits of your plan.'],
            ['target' => 'sub-plans', 'title' => 'Upgrade', 'text' => 'Compare the plans and pay for the one you need. A voucher code lowers the price.'],
            ['target' => 'sub-orders', 'title' => 'Orders', 'text' => 'Every order and its payment status. An unpaid order can be paid from here.'],
        ],
    ],
    'template-builder' => [
        'route' => 'admin.templates.builder',
        'steps' => [
            ['target' => 'builder-sections', 'panel' => 'sections', 'title' => 'Sections', 'text' => 'Add, reorder and pick the sections of the template. The selected one opens on the right.'],
            ['target' => 'builder-preview', 'panel' => 'preview', 'title' => 'Preview', 'text' => 'The template as guests will see it. Pick a phone size and check for text covered by ornaments.'],
            ['target' => 'builder-panel', 'panel' => 'edit', 'title' => 'Settings of the section', 'text' => 'Content, layout, colours, fonts, animation and ornaments of the selected section. Changes stay a draft until you save.'],
            ['target' => 'builder-save', 'panel' => 'preview', 'title' => 'Save', 'text' => 'Saving makes the changes count for new invitations.'],
            ['target' => 'builder-apply', 'panel' => 'preview', 'title' => 'Update client invitations', 'text' => 'Invitations made earlier keep their copy until you apply the saved template to them. Their content stays.'],
        ],
    ],
];
