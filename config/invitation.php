<?php

/*
|--------------------------------------------------------------------------
| Invitation Engine
|--------------------------------------------------------------------------
|
| Templates are pure configuration: they pick sections from this registry,
| choose variants, and set a theme and decoration. Adding a template never
| requires code (see docs/templates.md). Every variant is its own Blade file
| at resources/views/invitation/sections/{type}/{variant}.blade.php, so a
| new variant is one file plus its name in that section's "variants" list.
|
| "fields" drive both the editor form and its validation rules. Supported
| types: text, textarea, toggle, select, date, time, url, number, image,
| images, colors, repeater (with nested "fields" and "max" items).
| A field with "variants" is only shown in the editors for those layouts.
| A field with "admin_only" => true is only shown in the template builder: clients
| keep the template's value and cannot change it (SectionSettings).
| An image field with "focus" => true gets a "{key}_focus" field (type "focus",
| "x% y%") where the editor picks the part of a cropped photo that stays visible.
|
*/

$heading = ['key' => 'heading', 'label' => 'Heading', 'type' => 'text'];

return [

    'fields' => [
        'cover' => [
            // A line in Arabic letters above the title (e.g. the Basmala), set in the Arabic font (invitation.css "Cover Arabic line").
            ['key' => 'arabic_text', 'group' => 'text', 'label' => 'Arabic text above the title (e.g. Bismillah)', 'type' => 'text'],
            ['key' => 'title', 'group' => 'text', 'label' => 'Title', 'type' => 'text'],
            ['key' => 'subtitle', 'group' => 'text', 'label' => 'Subtitle', 'type' => 'text'],
            ['key' => 'date_text', 'group' => 'text', 'label' => 'Date text', 'type' => 'text'],
            // A photo above the names, in front of the background (invitation.partials.cover-photo). Same shape and
            // frame keys as the couple portraits, so the shared framed-photo partial draws it.
            ['key' => 'photo', 'group' => 'photo', 'label' => 'Cover photo (e.g. the couple)', 'type' => 'image', 'illustrations' => 'person', 'focus' => true],
            // A frame with two openings (two hearts, two rings) can hold a photo in each: "photo" left, this one right (photo-frame.js).
            ['key' => 'photo_second', 'group' => 'photo', 'label' => 'Second photo, for a frame with two openings (right side)', 'type' => 'image', 'illustrations' => 'person', 'focus' => true],
            // "above" keeps it in the text column; "free" places it anywhere on the cover (photo_x / photo_y, the
            // photo's centre in % of the cover), and the editors let it be dragged in the preview (cover-photo-drag.js).
            ['key' => 'photo_placement', 'group' => 'photo', 'label' => 'Photo placement', 'type' => 'select', 'options' => ['above' => 'Above the names', 'below' => 'Below the names', 'free' => 'Free (drag it in the preview)']],
            ['key' => 'photo_x', 'group' => 'photo', 'label' => 'Distance from the left', 'type' => 'number', 'slider' => true, 'signed' => false, 'min' => -10, 'max' => 110, 'step' => 1, 'shown_when' => ['photo_placement', 'free']],
            ['key' => 'photo_y', 'group' => 'photo', 'label' => 'Distance from the top', 'type' => 'number', 'slider' => true, 'signed' => false, 'min' => -10, 'max' => 110, 'step' => 1, 'shown_when' => ['photo_placement', 'free']],
            ['key' => 'photo_layer', 'group' => 'photo', 'label' => 'Photo layer', 'type' => 'select', 'shown_when' => ['photo_placement', 'free'], 'options' => ['back' => 'Behind the text', 'front' => 'In front of the text']],
            ['key' => 'photo_width', 'group' => 'photo', 'label' => 'Photo width', 'type' => 'number', 'slider' => true, 'min' => 10, 'max' => 100, 'step' => 1],
            // "none" keeps the photo whole, at its own proportions, with square corners.
            ['key' => 'photo_shape', 'group' => 'photo_style', 'label' => 'Photo shape', 'type' => 'select', 'hidden_when' => 'photo_frame', 'options' => ['circle' => 'Circle', 'oval' => 'Oval', 'arch' => 'Arch', 'rounded' => 'Rounded rectangle', 'none' => 'No shape (whole photo)']],
            ['key' => 'photo_tilt', 'group' => 'photo', 'label' => 'Photo tilt', 'type' => 'number', 'slider' => true, 'min' => -180, 'max' => 180, 'step' => 1, 'unit' => '°'],
            ['key' => 'photo_border_width', 'group' => 'photo_style', 'label' => 'Photo border thickness', 'type' => 'number', 'slider' => true, 'min' => 0, 'max' => 12, 'step' => 1, 'unit' => 'px', 'hidden_when' => 'photo_frame'],
            ['key' => 'photo_border_color', 'group' => 'photo_style', 'label' => 'Photo border color', 'type' => 'color', 'hidden_when' => 'photo_frame'],
            ['key' => 'photo_shadow', 'group' => 'photo_style', 'label' => 'Photo shadow', 'type' => 'select', 'options' => ['none' => 'None', 'soft' => 'Soft', 'strong' => 'Strong']],
            // Edges that fade to transparent (CSS mask); two neighbouring edges fade that corner.
            ['key' => 'photo_fade_top', 'group' => 'photo_style', 'label' => 'Fade the top edge', 'type' => 'toggle'],
            ['key' => 'photo_fade_bottom', 'group' => 'photo_style', 'label' => 'Fade the bottom edge', 'type' => 'toggle'],
            ['key' => 'photo_fade_left', 'group' => 'photo_style', 'label' => 'Fade the left edge', 'type' => 'toggle'],
            ['key' => 'photo_fade_right', 'group' => 'photo_style', 'label' => 'Fade the right edge', 'type' => 'toggle'],
            ['key' => 'photo_fade_size', 'group' => 'photo_style', 'label' => 'Fade length', 'type' => 'number', 'slider' => true, 'min' => 5, 'max' => 80, 'step' => 1],
            ['key' => 'photo_opacity', 'group' => 'photo_style', 'label' => 'Photo opacity', 'type' => 'number', 'slider' => true, 'min' => 10, 'max' => 100, 'step' => 1],
            ['key' => 'photo_frame', 'group' => 'photo_style', 'label' => 'Photo frame (transparent image with an opening in the middle)', 'type' => 'image', 'admin_only' => true, 'illustrations' => 'frame'],
            ['key' => 'photo_frame_inset', 'group' => 'photo_style', 'label' => 'Photo frame: photo margin inside the frame (%)', 'type' => 'number', 'admin_only' => true, 'min' => 0, 'max' => 40],
            ['key' => 'background_image', 'group' => 'background', 'label' => 'Background image', 'type' => 'image', 'illustrations' => 'cover', 'focus' => true],
            ['key' => 'background_motion', 'group' => 'background', 'label' => 'Background motion', 'type' => 'select', 'options' => ['none' => 'Still', 'zoom-out' => 'Slow zoom-out on open', 'drift' => 'Slow continuous zoom']],
            ['key' => 'overlay', 'group' => 'background', 'label' => 'Dark overlay on image', 'type' => 'toggle'],
            ['key' => 'frame_style', 'group' => 'layout', 'label' => 'Frame style', 'type' => 'select', 'variants' => ['framed'], 'options' => ['blur' => 'Blur (frosted glass)', 'transparent' => 'Transparent (outline only)', 'solid' => 'Solid']],
            ['key' => 'frame_shape', 'group' => 'layout', 'label' => 'Frame shape', 'type' => 'select', 'variants' => ['framed'], 'options' => ['rectangle' => 'Rounded rectangle', 'arch' => 'Arch (text centered)']],
            ['key' => 'alignment', 'group' => 'layout', 'label' => 'Alignment', 'type' => 'select', 'options' => ['center' => 'Center', 'left' => 'Left']],
            // Vertical place of the cover title in every design (App\Support\CoverTitle, invitation.css "Cover title").
            ['key' => 'title_position', 'group' => 'layout', 'label' => 'Title position (vertical)', 'type' => 'select', 'admin_only' => true, 'options' => ['design' => 'Design default', 'top' => 'Top', 'center' => 'Middle', 'bottom' => 'Bottom']],
            ['key' => 'title_offset', 'group' => 'layout', 'label' => 'Move the title up or down (% of the screen height)', 'type' => 'number', 'slider' => true, 'min' => -30, 'max' => 30, 'step' => 1, 'admin_only' => true],
            // Edges the cover text keeps clear of, for ornaments drawn there (App\Support\CoverSafeArea, invitation.css "Cover safe area"). 0 = the design's own.
            ['key' => 'safe_top', 'group' => 'layout', 'label' => 'Text-free area at the top (% of the screen height)', 'type' => 'number', 'slider' => true, 'min' => 0, 'max' => 45, 'step' => 1, 'admin_only' => true],
            ['key' => 'safe_bottom', 'group' => 'layout', 'label' => 'Text-free area at the bottom (% of the screen height)', 'type' => 'number', 'slider' => true, 'min' => 0, 'max' => 45, 'step' => 1, 'admin_only' => true],
            ['key' => 'safe_side', 'group' => 'layout', 'label' => 'Text-free area on each side (% of the width)', 'type' => 'number', 'slider' => true, 'min' => 0, 'max' => 45, 'step' => 1, 'admin_only' => true],
            // Lines of the cover title (App\Support\CoverTitle::parts, invitation.partials.cover-title). Three lines split it at the "&".
            ['key' => 'title_layout', 'group' => 'text', 'label' => 'Title layout (three lines split the names at the "&")', 'type' => 'select', 'admin_only' => true, 'options' => ['design' => 'Design default', 'line' => 'One line', 'stacked' => 'Three lines, stacked', 'cascade' => 'Three lines, staggered']],
            // Text on an arc (App\Support\CurvedText::html): positive arches up, negative sags.
            ['key' => 'title_curve', 'group' => 'text', 'label' => 'Curve the title (0 = straight)', 'type' => 'number', 'slider' => true, 'min' => -180, 'max' => 180, 'step' => 5, 'unit' => '°', 'admin_only' => true],
            ['key' => 'subtitle_curve', 'group' => 'text', 'label' => 'Curve the subtitle (0 = straight)', 'type' => 'number', 'slider' => true, 'min' => -180, 'max' => 180, 'step' => 5, 'unit' => '°', 'admin_only' => true],
            // Large handwriting for the line above the names, and the date on a ribbon (invitation.css "Date ribbon").
            ['key' => 'subtitle_size', 'group' => 'text', 'label' => 'Subtitle size', 'type' => 'number', 'slider' => true, 'signed' => false, 'min' => 50, 'max' => 250, 'step' => 5, 'admin_only' => true],
            ['key' => 'subtitle_style', 'group' => 'text', 'label' => 'Subtitle style', 'type' => 'select', 'admin_only' => true, 'options' => ['design' => 'Design default', 'script' => 'Large handwriting']],
            ['key' => 'date_style', 'group' => 'text', 'label' => 'Date style', 'type' => 'select', 'admin_only' => true, 'options' => ['plain' => 'Plain', 'ribbon' => 'On a ribbon']],
            // "Kepada Yth." and the guest's name above the cover button (invitation.partials.cover-guest). Empty texts use the placeholders.
            ['key' => 'guest_greeting', 'group' => 'guest', 'label' => 'Greet the guest above the button', 'type' => 'toggle'],
            ['key' => 'guest_salutation', 'group' => 'guest', 'label' => 'Greeting line', 'type' => 'text', 'placeholder' => 'Dear Sir/Madam', 'shown_when' => ['guest_greeting', true]],
            ['key' => 'guest_fallback', 'group' => 'guest', 'label' => 'Name shown when the link has no guest', 'type' => 'text', 'placeholder' => 'Our honored guest', 'shown_when' => ['guest_greeting', true]],
            ['key' => 'button_label', 'group' => 'button', 'label' => 'Button label', 'type' => 'text'],
            // With an icon only, the label stays as the button's name for screen readers.
            ['key' => 'button_display', 'group' => 'button', 'label' => 'Button shape', 'type' => 'select', 'options' => ['label' => 'Button with text', 'scroll' => 'Scroll icon only', 'arrow' => 'Down arrow only']],
            // Place of the button (App\Support\CoverButton): below the text, or pinned to the bottom of the screen.
            ['key' => 'button_position', 'group' => 'button', 'label' => 'Button position', 'type' => 'select', 'admin_only' => true, 'options' => ['design' => 'Design default', 'text' => 'Below the text', 'bottom' => 'Bottom of the screen']],
            ['key' => 'button_align', 'group' => 'button', 'label' => 'Button alignment', 'type' => 'select', 'admin_only' => true, 'options' => ['text' => 'Follow the text alignment', 'left' => 'Left', 'center' => 'Center', 'right' => 'Right']],
            // Desktop side panel (designs with the "desktop_panel" feature); empty fields reuse the cover's.
            // Admin only (the owner's choice, 2026-10-25): the template sets the panel, clients only fill the cover.
            ['key' => 'desktop_image', 'group' => 'desktop', 'label' => 'Desktop panel: background image', 'type' => 'image', 'illustrations' => 'cover', 'admin_only' => true, 'feature' => 'desktop_panel', 'focus' => true],
            ['key' => 'desktop_subtitle', 'group' => 'desktop', 'label' => 'Desktop panel: subtitle', 'type' => 'text', 'admin_only' => true, 'feature' => 'desktop_panel'],
            ['key' => 'desktop_title', 'group' => 'desktop', 'label' => 'Desktop panel: title', 'type' => 'text', 'admin_only' => true, 'feature' => 'desktop_panel'],
            ['key' => 'desktop_text', 'group' => 'desktop', 'label' => 'Desktop panel: text', 'type' => 'textarea', 'admin_only' => true, 'feature' => 'desktop_panel'],
            ['key' => 'desktop_text_position', 'group' => 'desktop', 'label' => 'Desktop panel: text position', 'type' => 'select', 'admin_only' => true, 'feature' => 'desktop_panel', 'options' => ['top' => 'Top', 'center' => 'Center', 'bottom' => 'Bottom']],
        ],
        // Opening greeting: an ornament, an opening line, the invitation message and the names.
        'greeting' => [
            ['key' => 'emblem', 'label' => 'Ornament above the text (transparent image)', 'type' => 'image', 'admin_only' => true, 'illustrations' => 'ornament'],
            ['key' => 'opening', 'label' => 'Opening line (e.g. Bismillahirrahmanirrahim)', 'type' => 'text'],
            ['key' => 'message', 'label' => 'Greeting', 'type' => 'textarea'],
            ['key' => 'names', 'label' => 'Names, separated by "&" (empty uses the cover title)', 'type' => 'text'],
        ],
        'couple' => [
            $heading,
            ['key' => 'opening', 'label' => 'Opening line (e.g. Bismillah in Arabic)', 'type' => 'text'],
            ['key' => 'intro', 'label' => 'Introduction', 'type' => 'textarea'],
            // Portrait mask and an optional frame image laid over every person's photo (invitation.partials.framed-photo).
            ['key' => 'photo_shape', 'group' => 'portrait', 'label' => 'Photo shape', 'type' => 'select', 'admin_only' => true, 'hidden_when' => 'photo_frame', 'options' => ['default' => 'Design default', 'rounded' => 'Rounded rectangle', 'circle' => 'Circle', 'oval' => 'Oval', 'arch' => 'Arch', 'custom' => 'Custom corners']],
            ['key' => 'photo_radius_top_left', 'group' => 'portrait', 'label' => 'Top left corner', 'type' => 'number', 'slider' => true, 'min' => 0, 'max' => 50, 'step' => 1, 'admin_only' => true, 'hidden_when' => 'photo_frame', 'shown_when' => ['photo_shape', 'custom']],
            ['key' => 'photo_radius_top_right', 'group' => 'portrait', 'label' => 'Top right corner', 'type' => 'number', 'slider' => true, 'min' => 0, 'max' => 50, 'step' => 1, 'admin_only' => true, 'hidden_when' => 'photo_frame', 'shown_when' => ['photo_shape', 'custom']],
            ['key' => 'photo_radius_bottom_right', 'group' => 'portrait', 'label' => 'Bottom right corner', 'type' => 'number', 'slider' => true, 'min' => 0, 'max' => 50, 'step' => 1, 'admin_only' => true, 'hidden_when' => 'photo_frame', 'shown_when' => ['photo_shape', 'custom']],
            ['key' => 'photo_radius_bottom_left', 'group' => 'portrait', 'label' => 'Bottom left corner', 'type' => 'number', 'slider' => true, 'min' => 0, 'max' => 50, 'step' => 1, 'admin_only' => true, 'hidden_when' => 'photo_frame', 'shown_when' => ['photo_shape', 'custom']],
            ['key' => 'photo_frame', 'group' => 'portrait', 'label' => 'Photo frame (transparent image with an opening in the middle)', 'type' => 'image', 'admin_only' => true, 'illustrations' => 'frame'],
            ['key' => 'photo_frame_inset', 'group' => 'portrait', 'label' => 'Photo frame: photo margin inside the frame (%)', 'type' => 'number', 'admin_only' => true, 'min' => 0, 'max' => 40],
            ['key' => 'people', 'label' => 'People', 'type' => 'repeater', 'max' => 6, 'fields' => [
                ['key' => 'name', 'label' => 'Name', 'type' => 'text'],
                ['key' => 'role', 'label' => 'Role (e.g. The Groom, 7 years old, Speaker)', 'type' => 'text'],
                ['key' => 'parents', 'label' => 'Parents / organization', 'type' => 'text'],
                ['key' => 'description', 'label' => 'Description', 'type' => 'textarea'],
                ['key' => 'photo', 'label' => 'Photo', 'type' => 'image', 'illustrations' => 'person', 'focus' => true],
                ['key' => 'photo_side', 'label' => 'Photo position', 'type' => 'select', 'variants' => ['photo-beside'], 'default' => 'left', 'options' => ['left' => 'Left of the name', 'right' => 'Right of the name']],
                ['key' => 'instagram', 'label' => 'Instagram URL', 'type' => 'url'],
                ['key' => 'tiktok', 'label' => 'TikTok URL', 'type' => 'url'],
                ['key' => 'facebook', 'label' => 'Facebook URL', 'type' => 'url'],
                ['key' => 'x', 'label' => 'X (Twitter) URL', 'type' => 'url'],
                ['key' => 'youtube', 'label' => 'YouTube URL', 'type' => 'url'],
            ]],
        ],
        'quote' => [
            ['key' => 'arabic_text', 'label' => 'Arabic text (optional)', 'type' => 'textarea'],
            ['key' => 'text', 'label' => 'Quote', 'type' => 'textarea'],
            ['key' => 'author', 'label' => 'Author / source', 'type' => 'text'],
            // A player card for the invitation's song under the quote (invitation.partials.music-player); hidden without music.
            ['key' => 'music_player', 'group' => 'music_player', 'label' => 'Music player under the quote', 'type' => 'toggle'],
            ['key' => 'music_player_photo', 'group' => 'music_player', 'label' => 'Photo on the player', 'type' => 'image', 'illustrations' => 'person', 'focus' => true, 'shown_when' => ['music_player', true]],
            ['key' => 'music_player_title', 'group' => 'music_player', 'label' => 'Show the song title (library songs)', 'type' => 'toggle', 'shown_when' => ['music_player', true]],
        ],
        'countdown' => [
            $heading,
            // Which event of the Events section the countdown (and its calendar) counts to: the earliest, or the nth
            // in the list (InvitationRenderer::countdownTarget()). The editors label the numbers with the event titles.
            ['key' => 'target_event', 'label' => 'Count down to', 'type' => 'select', 'options_from' => 'events', 'options' => ['earliest' => 'Earliest event', ...array_fill_keys(array_map('strval', range(1, 10)), 'Event :number')]],
            ['key' => 'expired_message', 'label' => 'Message after the event starts', 'type' => 'textarea'],
            // Layout "calendar": the month of the event with its date marked (App\Support\EventCalendar,
            // invitation.partials.countdown-calendar). Colors follow the theme.
            ['key' => 'calendar_mark', 'group' => 'calendar', 'label' => 'Mark on the event date', 'type' => 'select', 'variants' => ['calendar'], 'admin_only' => true, 'options' => ['heart' => 'Heart', 'circle' => 'Circle', 'square' => 'Square']],
            ['key' => 'calendar_frame', 'group' => 'calendar', 'label' => 'Calendar border', 'type' => 'select', 'variants' => ['calendar'], 'admin_only' => true, 'options' => ['dashed' => 'Dashed line', 'solid' => 'Solid line', 'none' => 'No border']],
            ['key' => 'calendar_week_start', 'group' => 'calendar', 'label' => 'Week starts on', 'type' => 'select', 'variants' => ['calendar'], 'admin_only' => true, 'options' => ['sunday' => 'Sunday', 'monday' => 'Monday']],
            ['key' => 'calendar_day_names', 'group' => 'calendar', 'label' => 'Day and month names', 'type' => 'select', 'variants' => ['calendar'], 'admin_only' => true, 'options' => ['id' => 'Indonesian (Min, Sen)', 'en' => 'English (Su, Mo)']],
            ['key' => 'calendar_sunday', 'group' => 'calendar', 'label' => 'Sundays in the accent color', 'type' => 'toggle', 'variants' => ['calendar'], 'admin_only' => true],
            ['key' => 'calendar_timer', 'group' => 'calendar', 'label' => 'Running countdown under the calendar', 'type' => 'toggle', 'variants' => ['calendar']],
        ],
        'event' => [
            $heading,
            ['key' => 'events', 'label' => 'Events', 'type' => 'repeater', 'max' => 10, 'fields' => [
                ['key' => 'title', 'label' => 'Event title', 'type' => 'text'],
                // Config "event_icons"; "auto" picks one from the title (InvitationRenderer::eventIcon).
                ['key' => 'icon', 'label' => 'Icon', 'type' => 'select', 'options' => [
                    'auto' => 'Automatic (from the title)', 'ring' => 'Ring', 'glasses' => 'Toast', 'calendar' => 'Calendar',
                    'mosque' => 'Mosque', 'church' => 'Church', 'meal' => 'Meal', 'music' => 'Music', 'heart' => 'Heart',
                ]],
                ['key' => 'date', 'label' => 'Date', 'type' => 'date'],
                ['key' => 'start_time', 'label' => 'Start time', 'type' => 'time'],
                // "08.00 – Until finished" instead of an end time (InvitationRenderer::events()).
                ['key' => 'until_finished', 'label' => 'Until finished (no end time)', 'type' => 'toggle'],
                ['key' => 'end_time', 'label' => 'End time', 'type' => 'time', 'hidden_if' => ['until_finished', true]],
                ['key' => 'venue', 'label' => 'Venue', 'type' => 'text'],
                ['key' => 'address', 'label' => 'Address', 'type' => 'textarea'],
                ['key' => 'description', 'label' => 'Description', 'type' => 'textarea'],
                ['key' => 'maps_url', 'label' => 'Google Maps URL', 'type' => 'url'],
                ['key' => 'notice', 'label' => 'Notice (e.g. family and invited guests only)', 'type' => 'textarea'],
                ['key' => 'add_to_calendar', 'label' => 'Show "Save to calendar" button', 'type' => 'toggle'],
            ]],
        ],
        'story' => [
            $heading,
            // Proportions of the entry photos (App\Support\PhotoStyle::RATIOS); "original" shows them uncropped.
            ['key' => 'photo_ratio', 'label' => 'Photo shape', 'type' => 'select', 'options' => ['default' => 'Design default', 'original' => 'Original (not cropped)', 'landscape' => 'Landscape 4:3', 'square' => 'Square 1:1', 'portrait' => 'Portrait 4:5']],
            ['key' => 'entries', 'label' => 'Story entries', 'type' => 'repeater', 'max' => 20, 'fields' => [
                ['key' => 'date', 'label' => 'Date or year', 'type' => 'text'],
                ['key' => 'title', 'label' => 'Title', 'type' => 'text'],
                ['key' => 'description', 'label' => 'Description', 'type' => 'textarea'],
                // Marker on the timeline (config "story_icons").
                ['key' => 'icon', 'label' => 'Icon', 'type' => 'select', 'default' => 'heart', 'options' => [
                    'heart' => 'Heart', 'chat' => 'Conversation', 'ring' => 'Ring', 'home' => 'Home', 'star' => 'Star',
                    'plane' => 'Travel', 'calendar' => 'Calendar', 'camera' => 'Photo', 'graduation' => 'Graduation', 'gift' => 'Gift',
                    'none' => 'No icon',
                ]],
                ['key' => 'image', 'label' => 'Image', 'type' => 'image', 'illustrations' => 'story', 'focus' => true],
            ]],
            ['key' => 'closing_quote', 'label' => 'Closing quote', 'type' => 'textarea'],
        ],
        'timeline' => [
            $heading,
            ['key' => 'items', 'label' => 'Items', 'type' => 'repeater', 'max' => 30, 'fields' => [
                ['key' => 'time', 'label' => 'Time', 'type' => 'text'],
                ['key' => 'title', 'label' => 'Title', 'type' => 'text'],
                ['key' => 'description', 'label' => 'Description', 'type' => 'textarea'],
            ]],
        ],
        'gallery' => [
            $heading,
            ['key' => 'images', 'label' => 'Photos', 'type' => 'images', 'max' => 30, 'illustrations' => 'gallery'],
            // Layout "collage" (invitation.partials.gallery-collage): mixed 2 + 1 prints, or a 2 × 2 grid paged with dots; optional tape.
            ['key' => 'collage_layout', 'label' => 'Arrangement of the prints', 'type' => 'select', 'variants' => ['collage'], 'options' => ['mixed' => 'Mixed: two side by side, one across', 'grid' => 'Grid of four, swipe for more']],
            ['key' => 'collage_tape', 'label' => 'Tape on each print', 'type' => 'toggle', 'variants' => ['collage']],
        ],
        'video' => [
            $heading,
            ['key' => 'url', 'label' => 'YouTube or Vimeo URL', 'type' => 'url'],
        ],
        'rsvp' => [
            $heading,
            ['key' => 'description', 'label' => 'Description', 'type' => 'textarea'],
            ['key' => 'deadline', 'label' => 'RSVP deadline', 'type' => 'date'],
            ['key' => 'closed_message', 'label' => 'Message after the deadline', 'type' => 'textarea'],
            ['key' => 'max_guests', 'label' => 'Max people per response (public link)', 'type' => 'number', 'min' => 1, 'max' => 20],
            ['key' => 'ask_meal_preference', 'label' => 'Ask for meal preference', 'type' => 'toggle'],
            ['key' => 'meal_options', 'label' => 'Meal options (comma-separated)', 'type' => 'text'],
        ],
        'wishes' => [
            $heading,
            ['key' => 'description', 'label' => 'Description', 'type' => 'textarea'],
            ['key' => 'show_messages', 'label' => 'Show approved wishes on the invitation', 'type' => 'toggle'],
            // Look of the form card and of each wish (invitation.css "Wishes card style"); "design" keeps the design's own.
            ['key' => 'card_style', 'group' => 'layout', 'label' => 'Card style (form and wishes)', 'type' => 'select', 'options' => ['design' => 'Design default', 'solid' => 'Solid', 'glass' => 'Translucent', 'outline' => 'Outline only', 'plain' => 'No card']],
            ['key' => 'button_icon', 'group' => 'layout', 'label' => 'Paper plane icon on the send button', 'type' => 'toggle'],
        ],
        'gift' => [
            $heading,
            ['key' => 'description', 'label' => 'Description', 'type' => 'textarea'],
            ['key' => 'accounts', 'label' => 'Accounts', 'type' => 'repeater', 'max' => 6, 'fields' => [
                ['key' => 'type', 'label' => 'Type', 'type' => 'select', 'options' => ['bank' => 'Bank', 'ewallet' => 'E-wallet']],
                ['key' => 'provider', 'label' => 'Bank / e-wallet', 'type' => 'text'],
                ['key' => 'account_number', 'label' => 'Account number', 'type' => 'text'],
                ['key' => 'account_name', 'label' => 'Account name', 'type' => 'text'],
            ]],
            ['key' => 'address', 'label' => 'Gift address', 'type' => 'textarea'],
            ['key' => 'wishlist_heading', 'label' => 'Gift registry heading', 'type' => 'text'],
            ['key' => 'wishlist', 'label' => 'Gift registry', 'type' => 'repeater', 'max' => 30, 'fields' => [
                ['key' => 'item', 'label' => 'Item', 'type' => 'text'],
                ['key' => 'url', 'label' => 'Shop link', 'type' => 'url'],
            ]],
        ],
        'maps' => [
            $heading,
            ['key' => 'venue', 'label' => 'Venue', 'type' => 'text'],
            ['key' => 'address', 'label' => 'Address', 'type' => 'textarea'],
            ['key' => 'maps_url', 'label' => 'Google Maps URL', 'type' => 'url'],
            ['key' => 'latitude', 'label' => 'Latitude', 'type' => 'number', 'min' => -90, 'max' => 90],
            ['key' => 'longitude', 'label' => 'Longitude', 'type' => 'number', 'min' => -180, 'max' => 180],
        ],
        'dress_code' => [
            $heading,
            ['key' => 'description', 'label' => 'Description', 'type' => 'textarea'],
            ['key' => 'colors', 'label' => 'Palette', 'type' => 'colors', 'max' => 8],
            ['key' => 'men', 'label' => 'Men', 'type' => 'text'],
            ['key' => 'women', 'label' => 'Women', 'type' => 'text'],
            ['key' => 'color_note', 'label' => 'Colors (text)', 'type' => 'text'],
            ['key' => 'avoid', 'label' => 'Please avoid', 'type' => 'text'],
            ['key' => 'notes', 'label' => 'Other notes (one per line, e.g. parking)', 'type' => 'textarea'],
        ],
        'contact' => [
            $heading,
            ['key' => 'contacts', 'label' => 'Contacts', 'type' => 'repeater', 'max' => 6, 'fields' => [
                ['key' => 'name', 'label' => 'Name', 'type' => 'text'],
                ['key' => 'role', 'label' => 'Role', 'type' => 'text'],
                ['key' => 'phone', 'label' => 'WhatsApp number', 'type' => 'text'],
            ]],
        ],
        'closing' => [
            $heading,
            // Shown inside the closing (unlike the common "background_photo", which sits behind the page).
            ['key' => 'photo', 'label' => 'Photo', 'type' => 'image', 'illustrations' => 'cover', 'focus' => true],
            ['key' => 'message', 'label' => 'Message', 'type' => 'textarea'],
            ['key' => 'sign_off', 'label' => 'Line before the signature (e.g. Sincerely,)', 'type' => 'text'],
            ['key' => 'signature', 'label' => 'Signature', 'type' => 'text'],
            ['key' => 'inviters', 'label' => 'Also inviting (one per line)', 'type' => 'textarea'],
        ],
        'health_protocol' => [
            $heading,
            ['key' => 'description', 'label' => 'Description', 'type' => 'textarea'],
            ['key' => 'items', 'label' => 'Guidelines', 'type' => 'repeater', 'max' => 8, 'fields' => [
                ['key' => 'icon', 'label' => 'Icon', 'type' => 'select', 'options' => [
                    'healthy' => 'Healthy', 'clean' => 'Hand washing', 'cough' => 'Cough etiquette', 'respect' => 'Respect',
                    'mask' => 'Mask', 'distance' => 'Distance', 'temperature' => 'Temperature check', 'sanitizer' => 'Hand sanitizer',
                    'attire' => 'Modest dress', 'no_smoking' => 'No smoking',
                ]],
                ['key' => 'text', 'label' => 'Text', 'type' => 'text'],
            ]],
        ],
    ],

    /*
    | Fields every section has, appended after its own fields ("except" lists the
    | section types without them). Their default value is null.
    */
    /*
    | Groups of editor fields (field key "group"; none means "content"), shown as collapsible parts of a section's
    | settings by livewire.partials.section-fields, in the order their first field appears. Labels are translated.
    */
    'field_groups' => [
        'content' => ['label' => 'Content', 'icon' => 'fa-regular fa-pen-to-square'],
        'text' => ['label' => 'Names & text', 'icon' => 'fa-solid fa-font'],
        'photo' => ['label' => 'Couple photo', 'icon' => 'fa-regular fa-image'],
        'photo_style' => ['label' => 'Photo style', 'icon' => 'fa-solid fa-sliders'],
        'portrait' => ['label' => 'Portrait style', 'icon' => 'fa-solid fa-sliders'],
        'background' => ['label' => 'Background', 'icon' => 'fa-solid fa-mountain-sun'],
        'layout' => ['label' => 'Layout & position', 'icon' => 'fa-solid fa-table-cells-large'],
        'guest' => ['label' => 'Guest greeting', 'icon' => 'fa-regular fa-address-card'],
        'button' => ['label' => 'Open button', 'icon' => 'fa-regular fa-hand-pointer'],
        'desktop' => ['label' => 'Desktop side panel', 'icon' => 'fa-solid fa-display'],
        'calendar' => ['label' => 'Calendar', 'icon' => 'fa-regular fa-calendar-days'],
        'music_player' => ['label' => 'Music player', 'icon' => 'fa-solid fa-music'],
    ],

    'common_fields' => [
        // Shown behind the page while this section is on screen; see invitation.partials.scroll-backdrop.
        ['key' => 'background_photo', 'group' => 'background', 'label' => 'Background photo (changes while scrolling)', 'type' => 'image', 'illustrations' => 'cover', 'focus' => true, 'except' => ['cover']],
        // How much of the theme color covers that photo; see invitation.partials.backdrop-attributes.
        ['key' => 'background_overlay', 'group' => 'background', 'label' => 'Background photo: overlay', 'type' => 'select', 'admin_only' => true, 'except' => ['cover'], 'options' => ['strong' => 'Strong (78%)', 'medium' => 'Medium (55%)', 'light' => 'Light (30%)', 'none' => 'None (photo only)']],
        // Card layout only (decoration "section_layout" = cards): this section's own frame, the space above its content
        // in percent of the card height and beside it in percent of the width (0 = the theme's), for a frame whose
        // opening differs from the theme's. Read by InvitationRenderer::cardStyle().
        ['key' => 'card_frame_style', 'group' => 'background', 'label' => 'Card frame', 'type' => 'select', 'admin_only' => true, 'feature' => 'section_frame', 'options' => ['theme' => 'Follow the theme', 'image' => 'Its own frame', 'none' => 'No frame']],
        ['key' => 'card_frame', 'group' => 'background', 'label' => 'Card frame image', 'type' => 'image', 'illustrations' => 'card', 'admin_only' => true, 'feature' => 'section_frame', 'shown_when' => ['card_frame_style', 'image']],
        ['key' => 'card_safe_top', 'group' => 'background', 'label' => 'Space above the content (% of the card height, 0 = theme)', 'type' => 'number', 'slider' => true, 'min' => 0, 'max' => 60, 'step' => 1, 'admin_only' => true, 'feature' => 'section_frame'],
        ['key' => 'card_frame_band', 'group' => 'background', 'label' => 'Frame lengthened at (% of its height, 0 = theme)', 'type' => 'number', 'slider' => true, 'min' => 0, 'max' => 90, 'step' => 1, 'admin_only' => true, 'feature' => 'section_frame'],
        ['key' => 'card_safe_side', 'group' => 'background', 'label' => 'Space beside the content (% of the card width, 0 = theme)', 'type' => 'number', 'slider' => true, 'min' => 0, 'max' => 40, 'step' => 1, 'admin_only' => true, 'feature' => 'section_frame'],
        // Extra room around the content, for ornaments drawn at the section's edges (InvitationRenderer::safeAreaStyle(),
        // invitation.css "Section safe area"). In % of the section width, as ornaments are sized, so it keeps up with them
        // on every screen. The cover has its own fields (App\Support\CoverSafeArea).
        ['key' => 'safe_top', 'group' => 'layout', 'label' => 'Text-free area at the top (% of the section width)', 'type' => 'number', 'slider' => true, 'min' => 0, 'max' => 60, 'step' => 1, 'admin_only' => true, 'except' => ['cover']],
        ['key' => 'safe_bottom', 'group' => 'layout', 'label' => 'Text-free area at the bottom (% of the section width)', 'type' => 'number', 'slider' => true, 'min' => 0, 'max' => 60, 'step' => 1, 'admin_only' => true, 'except' => ['cover']],
        ['key' => 'safe_side', 'group' => 'layout', 'label' => 'Text-free area on each side (% of the section width)', 'type' => 'number', 'slider' => true, 'min' => 0, 'max' => 30, 'step' => 1, 'admin_only' => true, 'except' => ['cover']],
    ],

    /*
    | Elements of each section type that have their own entrance animation (App\Services\Invitation\SectionAnimations,
    | template builder "Animation" group), element => label. A key is usually the field the element shows; a list
    | (repeater, images) animates each of its items. Every section view marks these elements with @animate('key').
    */
    'animation_targets' => [
        'cover' => ['photo' => 'Photo', 'arabic_text' => 'Arabic text', 'subtitle' => 'Subtitle', 'title' => 'Title', 'date_text' => 'Date text', 'button_label' => 'Button'],
        'greeting' => ['emblem' => 'Ornament', 'opening' => 'Opening line', 'message' => 'Greeting', 'names' => 'Names'],
        'couple' => ['heading' => 'Heading', 'opening' => 'Opening line', 'intro' => 'Introduction', 'people' => 'People (each person)'],
        'quote' => ['arabic_text' => 'Arabic text', 'text' => 'Quote', 'author' => 'Author', 'music_player' => 'Music player'],
        'countdown' => ['heading' => 'Heading', 'timer' => 'Countdown', 'expired_message' => 'Message after the date'],
        'event' => ['heading' => 'Heading', 'events' => 'Events (each event)'],
        'story' => ['heading' => 'Heading', 'entries' => 'Story (each entry)', 'closing_quote' => 'Closing quote'],
        'timeline' => ['heading' => 'Heading', 'items' => 'Schedule (each item)'],
        'gallery' => ['heading' => 'Heading', 'images' => 'Photos (each photo)'],
        'video' => ['heading' => 'Heading', 'url' => 'Video'],
        'rsvp' => ['heading' => 'Heading', 'description' => 'Description', 'form' => 'Form'],
        'wishes' => ['heading' => 'Heading', 'description' => 'Description', 'form' => 'Form', 'messages' => 'Wishes (each message)'],
        'gift' => ['heading' => 'Heading', 'description' => 'Description', 'accounts' => 'Accounts (each account)', 'address' => 'Gift address', 'wishlist' => 'Wishlist'],
        'maps' => ['heading' => 'Heading', 'venue' => 'Venue', 'address' => 'Address', 'maps_url' => 'Map and directions'],
        'dress_code' => ['heading' => 'Heading', 'description' => 'Description', 'colors' => 'Colors', 'attire' => 'Attire', 'notes' => 'Notes'],
        'contact' => ['heading' => 'Heading', 'contacts' => 'Contacts (each contact)'],
        'closing' => ['photo' => 'Photo', 'heading' => 'Heading', 'message' => 'Message', 'sign_off' => 'Sign-off', 'signature' => 'Signature', 'inviters' => 'Inviters'],
        'health_protocol' => ['heading' => 'Heading', 'description' => 'Description', 'items' => 'Protocols (each item)'],
    ],

    // The elements above that are lists: every item enters on its own and the list can zigzag (SectionAnimations).
    'animation_lists' => [
        'couple' => ['people'], 'event' => ['events'], 'story' => ['entries'], 'timeline' => ['items'], 'gallery' => ['images'],
        'wishes' => ['messages'], 'gift' => ['accounts'], 'dress_code' => ['attire'], 'contact' => ['contacts'], 'health_protocol' => ['items'],
    ],

    'sections' => [
        'cover' => [
            'label' => 'Cover',
            'icon' => 'fa-regular fa-image',
            'variants' => ['centered', 'framed'],
            'defaults' => ['arabic_text' => '', 'title' => '', 'subtitle' => '', 'date_text' => '', 'photo' => null, 'photo_second' => null, 'photo_placement' => 'above', 'photo_x' => 50, 'photo_y' => 30, 'photo_layer' => 'back', 'photo_width' => 50, 'photo_shape' => 'circle', 'photo_tilt' => 0, 'photo_border_width' => 0, 'photo_border_color' => '#ffffff', 'photo_shadow' => 'none', 'photo_fade_top' => false, 'photo_fade_bottom' => false, 'photo_fade_left' => false, 'photo_fade_right' => false, 'photo_fade_size' => 35, 'photo_opacity' => 100, 'photo_frame' => null, 'photo_frame_inset' => 12, 'background_image' => null, 'background_motion' => 'none', 'overlay' => true, 'frame_style' => 'blur', 'frame_shape' => 'rectangle', 'alignment' => 'center', 'title_position' => 'design', 'title_offset' => 0, 'safe_top' => 0, 'safe_bottom' => 0, 'safe_side' => 0, 'title_layout' => 'design', 'title_curve' => 0, 'subtitle_curve' => 0, 'subtitle_style' => 'design', 'subtitle_size' => 100, 'date_style' => 'plain', 'guest_greeting' => true, 'guest_salutation' => '', 'guest_fallback' => '', 'button_label' => 'Open Invitation', 'button_display' => 'label', 'button_position' => 'design', 'button_align' => 'text', 'desktop_image' => null, 'desktop_subtitle' => '', 'desktop_title' => '', 'desktop_text' => '', 'desktop_text_position' => 'center'],
        ],
        'greeting' => [
            'label' => 'Greeting',
            'icon' => 'fa-solid fa-hand-holding-heart',
            'variants' => ['default'],
            'defaults' => ['emblem' => null, 'opening' => '', 'message' => 'With gratitude, we invite you to celebrate this day with us.', 'names' => ''],
        ],
        'couple' => [
            'label' => 'Couple / Host',
            'icon' => 'fa-solid fa-user-group',
            'variants' => ['side-by-side', 'stacked', 'photo-beside'],
            'defaults' => ['heading' => 'The Hosts', 'opening' => '', 'intro' => '', 'photo_shape' => 'default', 'photo_radius_top_left' => 0, 'photo_radius_top_right' => 0, 'photo_radius_bottom_right' => 0, 'photo_radius_bottom_left' => 0, 'photo_frame' => null, 'photo_frame_inset' => 12, 'people' => []],
        ],
        'quote' => [
            'label' => 'Quote',
            'icon' => 'fa-solid fa-quote-left',
            'variants' => ['default'],
            'defaults' => ['arabic_text' => '', 'text' => '', 'author' => '', 'music_player' => false, 'music_player_photo' => null, 'music_player_title' => true],
        ],
        'countdown' => [
            'label' => 'Countdown',
            'icon' => 'fa-regular fa-clock',
            'variants' => ['default', 'calendar'],
            'defaults' => ['target_event' => 'earliest', 'heading' => 'Counting Down', 'expired_message' => 'The celebration has begun. Thank you for being part of it.', 'calendar_mark' => 'heart', 'calendar_frame' => 'dashed', 'calendar_week_start' => 'sunday', 'calendar_day_names' => 'id', 'calendar_sunday' => true, 'calendar_timer' => false],
        ],
        'event' => [
            'label' => 'Event',
            'icon' => 'fa-regular fa-calendar',
            'variants' => ['cards', 'list', 'centered'],
            'defaults' => ['heading' => 'Save the Date', 'events' => []],
        ],
        'story' => [
            'label' => 'Story',
            'icon' => 'fa-solid fa-book-open',
            'variants' => ['default'],
            'defaults' => ['heading' => 'Our Story', 'photo_ratio' => 'default', 'entries' => [], 'closing_quote' => ''],
        ],
        'timeline' => [
            'label' => 'Timeline',
            'icon' => 'fa-solid fa-list-ol',
            'variants' => ['default'],
            'defaults' => ['heading' => 'Rundown', 'items' => []],
        ],
        'gallery' => [
            'label' => 'Gallery',
            'icon' => 'fa-regular fa-images',
            'variants' => ['grid', 'masonry', 'slideshow', 'collage'],
            'defaults' => ['heading' => 'Gallery', 'images' => [], 'collage_layout' => 'mixed', 'collage_tape' => false],
        ],
        'video' => [
            'label' => 'Video',
            'icon' => 'fa-solid fa-play',
            'variants' => ['default'],
            'defaults' => ['heading' => 'Watch', 'url' => ''],
        ],
        'rsvp' => [
            'label' => 'RSVP',
            'icon' => 'fa-regular fa-circle-check',
            'variants' => ['default'],
            'defaults' => ['heading' => 'Will You Attend?', 'description' => 'Kindly let us know if you can join us.', 'deadline' => null, 'closed_message' => 'RSVP is now closed. Thank you!', 'max_guests' => 5, 'ask_meal_preference' => false, 'meal_options' => ''],
        ],
        'wishes' => [
            'label' => 'Wishes',
            'icon' => 'fa-regular fa-comment-dots',
            'variants' => ['default'],
            'defaults' => ['heading' => 'Wishes', 'description' => 'Leave a kind note for the hosts.', 'show_messages' => true, 'card_style' => 'design', 'button_icon' => false],
        ],
        'gift' => [
            'label' => 'Digital Gift',
            'icon' => 'fa-solid fa-gift',
            'variants' => ['default'],
            'defaults' => ['heading' => 'Wedding Gift', 'description' => 'Your presence is the greatest gift.', 'accounts' => [], 'address' => '', 'wishlist_heading' => 'Gift Registry', 'wishlist' => []],
        ],
        'maps' => [
            'label' => 'Maps',
            'icon' => 'fa-solid fa-location-dot',
            'variants' => ['default'],
            'defaults' => ['heading' => 'Location', 'venue' => '', 'address' => '', 'maps_url' => '', 'latitude' => null, 'longitude' => null],
        ],
        'dress_code' => [
            'label' => 'Dress Code',
            'icon' => 'fa-solid fa-shirt',
            'variants' => ['default'],
            'defaults' => ['heading' => 'Dress Code', 'description' => '', 'colors' => [], 'men' => '', 'women' => '', 'color_note' => '', 'avoid' => '', 'notes' => ''],
        ],
        'contact' => [
            'label' => 'Contact',
            'icon' => 'fa-solid fa-phone',
            'variants' => ['default'],
            'defaults' => ['heading' => 'Contact', 'contacts' => []],
        ],
        'closing' => [
            'label' => 'Closing',
            'icon' => 'fa-regular fa-heart',
            'variants' => ['default'],
            'defaults' => ['heading' => 'Thank You', 'photo' => null, 'message' => '', 'sign_off' => '', 'signature' => '', 'inviters' => ''],
        ],
        'health_protocol' => [
            'label' => 'Health Protocol',
            'icon' => 'fa-solid fa-shield-heart',
            'variants' => ['default'],
            'defaults' => ['heading' => 'Health Protocol', 'description' => 'This event follows health protocols.', 'items' => [
                ['icon' => 'healthy', 'text' => 'Come in good health'],
                ['icon' => 'clean', 'text' => 'Keep the venue clean'],
                ['icon' => 'cough', 'text' => 'Cover coughs and sneezes'],
                ['icon' => 'respect', 'text' => 'Respect and care for each other'],
            ]],
        ],
    ],

    /*
    | Icons for health protocol items (Font Awesome classes, never user input).
    */
    // Story entry markers (story field "icon").
    'event_icons' => [
        'ring' => 'fa-solid fa-ring',
        'glasses' => 'fa-solid fa-champagne-glasses',
        'calendar' => 'fa-regular fa-calendar-check',
        'mosque' => 'fa-solid fa-mosque',
        'church' => 'fa-solid fa-church',
        'meal' => 'fa-solid fa-utensils',
        'music' => 'fa-solid fa-music',
        'heart' => 'fa-regular fa-heart',
    ],

    'story_icons' => [
        'heart' => 'fa-regular fa-heart',
        'chat' => 'fa-regular fa-comments',
        'ring' => 'fa-solid fa-ring',
        'home' => 'fa-solid fa-house',
        'star' => 'fa-regular fa-star',
        'plane' => 'fa-solid fa-plane',
        'calendar' => 'fa-regular fa-calendar-check',
        'camera' => 'fa-solid fa-camera-retro',
        'graduation' => 'fa-solid fa-graduation-cap',
        'gift' => 'fa-solid fa-gift',
    ],

    'health_protocol_icons' => [
        'healthy' => 'fa-solid fa-heart-pulse',
        'clean' => 'fa-solid fa-hands-bubbles',
        'cough' => 'fa-solid fa-head-side-cough',
        'respect' => 'fa-solid fa-handshake-angle',
        'mask' => 'fa-solid fa-head-side-mask',
        'distance' => 'fa-solid fa-people-arrows',
        'temperature' => 'fa-solid fa-temperature-half',
        'sanitizer' => 'fa-solid fa-pump-soap',
        'attire' => 'fa-solid fa-shirt',
        'no_smoking' => 'fa-solid fa-ban-smoking',
    ],

    /*
    | Safe web fonts (served from fonts.bunny.net). Clients may only pick from
    | this list — arbitrary external font URLs are never accepted.
    */
    'fonts' => [
        'Playfair Display' => ['category' => 'serif', 'bunny' => 'playfair-display:400,500,600,700', 'fallback' => 'Georgia, serif'],
        'Cormorant Garamond' => ['category' => 'serif', 'bunny' => 'cormorant-garamond:300,400,500,600,700', 'fallback' => 'Georgia, serif'],
        'Lora' => ['category' => 'serif', 'bunny' => 'lora:400,500,600,700', 'fallback' => 'Georgia, serif'],
        'Libre Baskerville' => ['category' => 'serif', 'bunny' => 'libre-baskerville:400,500,600,700', 'fallback' => 'Georgia, serif'],
        'DM Sans' => ['category' => 'sans-serif', 'bunny' => 'dm-sans:300,400,500,600,700', 'fallback' => 'system-ui, sans-serif'],
        'Inter' => ['category' => 'sans-serif', 'bunny' => 'inter:300,400,500,600,700', 'fallback' => 'system-ui, sans-serif'],
        'Poppins' => ['category' => 'sans-serif', 'bunny' => 'poppins:300,400,500,600,700', 'fallback' => 'system-ui, sans-serif'],
        'Montserrat' => ['category' => 'sans-serif', 'bunny' => 'montserrat:300,400,500,600,700', 'fallback' => 'system-ui, sans-serif'],
        'Jost' => ['category' => 'sans-serif', 'bunny' => 'jost:300,400,500,600,700', 'fallback' => 'system-ui, sans-serif'],
        'Cinzel' => ['category' => 'display', 'bunny' => 'cinzel:400,500,600,700', 'fallback' => 'Georgia, serif'],
        'Cinzel Decorative' => ['category' => 'display', 'bunny' => 'cinzel-decorative:400,700', 'fallback' => 'Georgia, serif'],
        'Amiri' => ['category' => 'serif', 'bunny' => 'amiri:400,700', 'fallback' => 'serif'],
        'Marcellus' => ['category' => 'display', 'bunny' => 'marcellus:400', 'fallback' => 'Georgia, serif'],
        'Great Vibes' => ['category' => 'handwritten', 'bunny' => 'great-vibes:400', 'fallback' => 'cursive'],
        'Dancing Script' => ['category' => 'handwritten', 'bunny' => 'dancing-script:400,500,600,700', 'fallback' => 'cursive'],
        'Parisienne' => ['category' => 'handwritten', 'bunny' => 'parisienne:400', 'fallback' => 'cursive'],
        // Rounded marker and print handwriting, for playful doodle designs.
        'Gochi Hand' => ['category' => 'handwritten', 'bunny' => 'gochi-hand:400', 'fallback' => 'cursive'],
        'Patrick Hand' => ['category' => 'handwritten', 'bunny' => 'patrick-hand:400', 'fallback' => 'cursive'],
    ],

    'theme_options' => [
        'button_style' => ['solid', 'outline', 'pill'],
        'border_radius' => ['none', 'small', 'medium', 'large'],
        'section_spacing' => ['compact', 'normal', 'relaxed'],
        // "default" keeps each design's own weights; a number overrides headings / running text.
        'heading_weight' => ['default', '100', '200', '300', '400', '500', '600', '700', '800', '900'],
        'body_weight' => ['default', '100', '200', '300', '400', '500', '600', '700', '800', '900'],
    ],

    'default_theme' => [
        'primary_color' => '#365149',
        'secondary_color' => '#c8634b',
        'background_color' => '#f6f4ef',
        'surface_color' => '#ffffff',
        'text_color' => '#1f2d2a',
        'font_heading' => 'Playfair Display',
        'font_body' => 'DM Sans',
        'heading_weight' => 'default',
        'body_weight' => 'default',
        'button_style' => 'solid',
        'border_radius' => 'medium',
        'section_spacing' => 'normal',
    ],

    'theme_presets' => [
        'elegant' => ['primary_color' => '#365149', 'secondary_color' => '#b08d57', 'background_color' => '#f6f4ef', 'surface_color' => '#ffffff', 'text_color' => '#1f2d2a', 'font_heading' => 'Cormorant Garamond', 'font_body' => 'DM Sans', 'button_style' => 'solid', 'border_radius' => 'small'],
        'classic' => ['primary_color' => '#2b3a55', 'secondary_color' => '#8c6a43', 'background_color' => '#fbf8f2', 'surface_color' => '#ffffff', 'text_color' => '#232323', 'font_heading' => 'Libre Baskerville', 'font_body' => 'Lora', 'button_style' => 'outline', 'border_radius' => 'none'],
        'modern' => ['primary_color' => '#111827', 'secondary_color' => '#2563eb', 'background_color' => '#ffffff', 'surface_color' => '#f3f4f6', 'text_color' => '#111827', 'font_heading' => 'Montserrat', 'font_body' => 'Inter', 'button_style' => 'pill', 'border_radius' => 'large'],
        'minimal' => ['primary_color' => '#262626', 'secondary_color' => '#737373', 'background_color' => '#ffffff', 'surface_color' => '#fafafa', 'text_color' => '#262626', 'font_heading' => 'DM Sans', 'font_body' => 'DM Sans', 'button_style' => 'outline', 'border_radius' => 'small', 'section_spacing' => 'relaxed'],
        'luxury' => ['primary_color' => '#c9a227', 'secondary_color' => '#e8d9a8', 'background_color' => '#141414', 'surface_color' => '#1f1f1f', 'text_color' => '#f5f0e1', 'font_heading' => 'Cinzel', 'font_body' => 'Montserrat', 'button_style' => 'outline', 'border_radius' => 'none'],
        'romantic' => ['primary_color' => '#b5576b', 'secondary_color' => '#e9b8c1', 'background_color' => '#fdf5f6', 'surface_color' => '#ffffff', 'text_color' => '#4a2c33', 'font_heading' => 'Great Vibes', 'font_body' => 'Lora', 'button_style' => 'pill', 'border_radius' => 'large'],
    ],

    /*
    | Instagram Story image: one-tap suggestions for its headline. They are content
    | printed on the image as written (not UI text), so they are not translated.
    */
    'story_headlines' => ['Save the Date', 'The Wedding of', 'Kami Menikah', 'Undangan Pernikahan'],

    /*
    | Background music (rules.md section 30): MP3 only. Clients upload up to
    | "max_upload_kb" (plan feature "custom_music"); admins fill the library.
    */
    'music' => [
        'max_upload_kb' => 10240,
        // Livewire's temporary uploads stop at 12 MB (its default rule), so stay at or below that.
        'max_library_upload_kb' => 12288,
        // Latest second a song may start at.
        'max_start_at' => 600,
        // How many seconds of the song play from "start_at" (the part chosen on the editor's timeline); 0 = to the end.
        'clip_lengths' => [0, 15, 30, 60],
    ],

    /*
    | Design packs: the look of an invitation page. A design lives in
    | resources/views/designs/{key}/ with an optional page.blade.php and optional
    | sections/{type}.blade.php overrides; sections it does not override use the
    | classic views. "fonts" are always loaded on top of the theme fonts and
    | "assets" are extra Vite entries (also listed in vite.config.js). "features" unlock
| design-specific fields (a field with "feature" => 'x' only shows for designs with x).
    | See docs/templates.md → "Paket desain".
    */
    'designs' => [
        'classic' => [
            'label' => 'Classic',
            'description' => 'Centered sections on the theme colors. Works with every section.',
            'fonts' => ['Amiri'],
            'assets' => [],
            'features' => [],
            // Floating section menu when decoration "nav_display" is "design": shown or not, and the section types it lists.
            'nav' => ['show' => false, 'auto' => ['cover', 'couple', 'event', 'gallery', 'wishes']],
        ],
        'mocha-glass' => [
            'label' => 'Mocha Glass',
            'description' => 'Full-screen photo cover that slides away, frosted glass cards, sparkles, and a bottom menu. Desktop shows a photo panel beside the invitation.',
            'fonts' => ['Cormorant Garamond', 'Amiri'],
            'assets' => ['resources/css/designs/mocha-glass.css', 'resources/js/designs/mocha-glass.js'],
            // A photo panel beside the invitation on wide screens, with its own content and ornaments.
            'features' => ['desktop_panel'],
            'nav' => ['show' => true, 'auto' => ['cover', 'couple', 'event', 'gallery', 'gift', 'wishes']],
        ],
        'botanical-cream' => [
            'label' => 'Botanical Cream',
            'description' => 'Soft cream pages with botanical line art: a cover photo fading into the page, script names with a monogram, icon cards, a story timeline, and a labelled bottom menu with a full menu. Desktop shows a photo panel beside the invitation.',
            'fonts' => ['Cormorant Garamond', 'Great Vibes', 'Amiri'],
            'assets' => ['resources/css/designs/botanical-cream.css', 'resources/js/designs/botanical-cream.js'],
            'features' => ['desktop_panel'],
            'nav' => ['show' => true, 'auto' => ['cover', 'couple', 'event', 'gallery', 'wishes']],
        ],
        'palace' => [
            'label' => 'Palace',
            'description' => 'A palace at dusk seen through a marble gate, with pillars and curtains in front. Made for depth motion and the door opening: the layers are ornaments on the classic sections.',
            'fonts' => ['Cinzel', 'Cormorant Garamond', 'Amiri'],
            'assets' => ['resources/css/designs/palace.css'],
            'features' => [],
            'nav' => ['show' => false, 'auto' => ['cover', 'couple', 'event', 'gallery', 'wishes']],
            // Free stock images used by the design's ornaments: the license asks for a visible credit on every page.
            'credits' => [['label' => 'Freepik', 'url' => 'https://www.freepik.com']],
        ],
        'rose-garden' => [
            'label' => 'Rose Garden',
            'description' => 'A rose greenhouse seen through a peach rose arch, with rose bushes and hanging blossoms in front. Made for depth motion and the envelope opening: the layers are ornaments on the classic sections.',
            'fonts' => ['Cormorant Garamond', 'Amiri'],
            'assets' => ['resources/css/designs/rose-garden.css'],
            'features' => [],
            'nav' => ['show' => false, 'auto' => ['cover', 'couple', 'event', 'gallery', 'wishes']],
            // Free stock images used by the design's ornaments: the license asks for a visible credit on every page.
            'credits' => [['label' => 'Freepik', 'url' => 'https://www.freepik.com']],
        ],
    ],

    /*
    | Decoration layer: ornamental styling on top of the theme. Like the theme,
    | it is copied onto an invitation when the invitation is created.
    */
    'decoration_options' => [
        // "line" is also each design pack's own divider mark; "image" is a library ornament ("divider_image"
        // = illustration ULID, resolved like heading_ornament_image) at "divider_size", in every design.
        'divider' => ['line', 'dots', 'flourish', 'none', 'image'],
        'divider_size' => ['small', 'medium', 'large'],
        'texture' => ['none', 'paper', 'linen', 'grain'],
        // Entrance animation of sections and design blocks (.inv-animate), see resources/css/invitation.css.
        'animation' => ['none', 'fade', 'fade-up', 'zoom', 'slide', 'reveal', 'card3d'],
        'animation_speed' => ['slow', 'normal', 'fast'],
        // How guests move between sections: scrolling down, or swiping sideways page by page (resources/js/page-swipe.js).
        'scroll_direction' => ['vertical', 'horizontal'],
        // Depth motion (resources/js/depth-motion.js): elements with a depth (ornaments, see ornament_options) shift
        // with the scroll, with the tilt of the phone or the mouse, or both; "depth_strength" scales the shift.
        'depth_motion' => ['none', 'scroll', 'tilt', 'both'],
        'depth_strength' => ['subtle', 'normal', 'strong'],
        // Opening (resources/js/cover-opening.js): when the guest taps the cover's open button, a still copy of the
        // cover opens in 3D over the page (two doors, a card turned over, or an envelope flap) while the page moves on.
        'opening' => ['none', 'doors', 'flip', 'envelope'],
        // Card layout (invitation.css "Card layout", designs without their own page frame): every section is a card,
        // one screen tall, on a frame image ("card_frame" = image: the library illustration ULID in "card_frame_image",
        // resolved like divider_image), with its content inside the frame's safe area. The frame is stretched over the
        // card, so its carved top and bottom are a share of the card height: top and bottom in percent of the height,
        // the sides in percent of the width.
        // A section can take its own frame (section fields "card_frame_style", "card_frame", "card_safe_top").
        'section_layout' => ['flow', 'cards'],
        'card_frame' => ['none', 'image'],
        'card_safe_top' => array_map('strval', range(0, 60)),
        'card_safe_side' => array_map('strval', range(0, 40)),
        'card_safe_bottom' => array_map('strval', range(0, 60)),
        // Where a card taller than its frame lengthens the frame: a thin band at this height (percent of the frame),
        // which should cross only plain carving (not a lantern or a flower). See card-layout.js.
        'card_frame_band' => array_map('strval', range(10, 90)),
        // Color around the cards: the theme background or the primary color.
        'card_page' => ['background', 'primary'],
        // Cards turn a little with the tilt of the phone or the mouse (depth-motion.js, needs depth_motion tilt/both).
        'card_tilt' => ['off', 'on'],
        // Lines drawn as if in crayon (invitation.css "Crayon strokes", SVG filters in layouts.invitation): "ornaments"
        // roughens ornaments, dividers, heading ornaments and card frames; "all" also headings and text (more softly).
        'crayon' => ['none', 'ornaments', 'all'],
        // Petals and sparkles that fall once when the invitation opens (resources/js/particles.js).
        'particles' => ['none', 'petals', 'sparkles', 'both'],
        // Wide screens, for designs without their own page frame: a phone-width column on a blurred
        // cover photo, the column beside a cover panel (unlocks the "desktop_panel" feature), or full width.
        'desktop_layout' => ['column', 'split', 'full'],
        // Under every section heading, in every design: the design's own ("design"), none, a built-in line icon
        // (public/images/heading-ornaments/{name}.svg, drawn in the secondary color) or a library image ("image").
        // The image is the illustration ULID in "heading_ornament_image", resolved by InvitationRenderer.
        'heading_ornament' => ['design', 'none', 'sprig', 'heart', 'diamond', 'flower', 'dots', 'line', 'image'],
        'heading_ornament_size' => ['small', 'medium', 'large'],
        // Base size of section headings and of section text (resources/css/invitation.css, "Font sizes").
        'heading_scale' => ['small', 'normal', 'large', 'xlarge'],
        'text_scale' => ['small', 'normal', 'large', 'xlarge'],
        // Floating section menu: as the design decides ("design", see designs.*.nav), always, or never.
        // Its entries are "nav_items", cleaned by DecorationResolver (see "navigation"); empty means picked automatically.
        'nav_display' => ['design', 'show', 'hide'],
    ],

    'default_decoration' => [
        'heading_ornament' => 'design',
        'heading_ornament_size' => 'medium',
        'heading_ornament_image' => '',
        'heading_scale' => 'normal',
        'text_scale' => 'normal',
        'divider' => 'line',
        'divider_image' => '',
        'divider_size' => 'medium',
        'texture' => 'none',
        'animation' => 'none',
        'animation_speed' => 'normal',
        'scroll_direction' => 'vertical',
        'depth_motion' => 'none',
        'depth_strength' => 'normal',
        'opening' => 'none',
        'section_layout' => 'flow',
        'card_frame' => 'none',
        'card_frame_image' => '',
        'card_safe_top' => '24',
        'card_safe_side' => '16',
        'card_safe_bottom' => '24',
        'card_frame_band' => '50',
        'card_page' => 'background',
        'card_tilt' => 'off',
        'particles' => 'none',
        'crayon' => 'none',
        'desktop_layout' => 'column',
        'nav_display' => 'design',
        'nav_items' => [],
    ],

    /*
    | Floating section menu (invitation.partials.nav, App\Services\Invitation\NavigationMenu). An entry links to the
    | first section of its type; an entry whose section is not on the page is left out. Icons are stored by name,
    | never as a class. Each type has a default icon and label (English, translated when shown).
    */
    'navigation' => [
        'max_items' => 5,
        'label_max' => 16,
        // Name => Font Awesome class and a spoken name (English, translated) for the builder's icon picker.
        'icons' => [
            'house' => ['class' => 'fa-solid fa-house', 'label' => 'House'],
            'envelope-open' => ['class' => 'fa-regular fa-envelope-open', 'label' => 'Open envelope'],
            'heart' => ['class' => 'fa-regular fa-heart', 'label' => 'Heart'],
            'ring' => ['class' => 'fa-solid fa-ring', 'label' => 'Ring'],
            'couple' => ['class' => 'fa-solid fa-user-group', 'label' => 'Two people'],
            'hands' => ['class' => 'fa-solid fa-hands-praying', 'label' => 'Praying hands'],
            'calendar' => ['class' => 'fa-regular fa-calendar', 'label' => 'Calendar'],
            'clock' => ['class' => 'fa-regular fa-clock', 'label' => 'Clock'],
            'book' => ['class' => 'fa-solid fa-book-open', 'label' => 'Open book'],
            'images' => ['class' => 'fa-regular fa-images', 'label' => 'Photos'],
            'camera' => ['class' => 'fa-solid fa-camera-retro', 'label' => 'Camera'],
            'film' => ['class' => 'fa-solid fa-film', 'label' => 'Film'],
            'check' => ['class' => 'fa-regular fa-circle-check', 'label' => 'Check mark'],
            'comment' => ['class' => 'fa-regular fa-comment-dots', 'label' => 'Speech bubble'],
            'envelope' => ['class' => 'fa-regular fa-envelope', 'label' => 'Envelope'],
            'gift' => ['class' => 'fa-solid fa-gift', 'label' => 'Gift'],
            'location' => ['class' => 'fa-solid fa-location-dot', 'label' => 'Map pin'],
            'shirt' => ['class' => 'fa-solid fa-shirt', 'label' => 'Shirt'],
            'phone' => ['class' => 'fa-solid fa-phone', 'label' => 'Phone'],
            'quote' => ['class' => 'fa-solid fa-quote-left', 'label' => 'Quote mark'],
            'shield' => ['class' => 'fa-solid fa-shield-heart', 'label' => 'Shield'],
        ],
        'defaults' => [
            'cover' => ['icon' => 'house', 'label' => 'Home'],
            'greeting' => ['icon' => 'hands', 'label' => 'Greeting'],
            'couple' => ['icon' => 'couple', 'label' => 'Couple'],
            'quote' => ['icon' => 'quote', 'label' => 'Quote'],
            'countdown' => ['icon' => 'clock', 'label' => 'Countdown'],
            'event' => ['icon' => 'calendar', 'label' => 'Event'],
            'story' => ['icon' => 'heart', 'label' => 'Love Story'],
            'timeline' => ['icon' => 'book', 'label' => 'Timeline'],
            'gallery' => ['icon' => 'images', 'label' => 'Gallery'],
            'video' => ['icon' => 'film', 'label' => 'Video'],
            'rsvp' => ['icon' => 'check', 'label' => 'RSVP'],
            'wishes' => ['icon' => 'comment', 'label' => 'Wishes'],
            'gift' => ['icon' => 'gift', 'label' => 'Gift'],
            'maps' => ['icon' => 'location', 'label' => 'Location'],
            'dress_code' => ['icon' => 'shirt', 'label' => 'Dress Code'],
            'contact' => ['icon' => 'phone', 'label' => 'Contact'],
            'closing' => ['icon' => 'envelope', 'label' => 'Closing'],
            'health_protocol' => ['icon' => 'shield', 'label' => 'Health'],
        ],
    ],

    /*
    | Ornaments: transparent images (illustration category "ornament") placed freely on a
    | section. Every section of a template has its own list (schema.sections.*.ornaments,
    | copied to invitation_sections.theme). Positions are percentages of the section box;
    | "anchor" is the point of the image that sits on (x, y) and the pivot of its motion.
    | Each ornament enters with its own effect, duration and delay, so a template can
    | choreograph its sections. Cleaned by App\Services\Invitation\Ornaments.
    */
    'ornament_options' => [
        'max_per_section' => 60,
        'anchors' => ['top-left', 'top', 'top-right', 'left', 'center', 'right', 'bottom-left', 'bottom', 'bottom-right'],
        'layers' => ['front', 'back'],
        'enters' => ['none', 'fade', 'fade-up', 'fade-down', 'fade-left', 'fade-right', 'zoom-in', 'zoom-in-up', 'zoom-in-left', 'zoom-in-right', 'zoom-out'],
        // glow: breathes like a lantern's light; shimmer: a band of light that sweeps across (for a light streak image).
        'motions' => ['none', 'sway', 'float', 'glow', 'shimmer'],
        // rotate: degrees, -180 to 180, turned around the ornament's centre. opacity: percent, 5 to 100.
        // depth: -max_depth (far, lags behind) to max_depth (near, moves ahead); 0 stays with the page. Used only
        // when the template's decoration "depth_motion" is on.
        'max_depth' => 5,
        // Widest ornament, percent of the section: a backdrop layer must overhang the section so its depth shift
        // never shows an edge.
        'max_width' => 300,
        'defaults' => ['x' => 0, 'y' => 100, 'width' => 35, 'anchor' => 'bottom-left', 'flip' => false, 'flip_y' => false, 'rotate' => 0, 'layer' => 'front', 'enter' => 'fade-up', 'duration' => 1.6, 'delay' => 0, 'motion' => 'sway', 'opacity' => 100, 'depth' => 0],
    ],

];
