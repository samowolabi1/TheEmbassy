<?php

// Church details, branding and links used across the site.
// To deploy for another church, change this file and config/content/, and replace the logo in public/images.
// Values in [brackets] are placeholders: the church fills them in at admin › Settings & roles (config/settings.php).

$marketName = env('CHURCH_MARKET_NAME', 'Tribe Market');

return [

    'name' => env('CHURCH_NAME', 'RCCG The Royal Tribe Embassy'),
    'short_name' => env('CHURCH_SHORT_NAME', 'The Royal Tribe Embassy'),

    'brand' => [
        // The two-line wordmark beside the logo.
        'wordmark' => env('CHURCH_WORDMARK', 'THE ROYAL TRIBE'),
        'wordmark_sub' => env('CHURCH_WORDMARK_SUB', 'EMBASSY'),
        // Path under public/.
        'logo' => env('CHURCH_LOGO', 'images/royal-tribe-logo.jpg'),
        'app_name' => env('CHURCH_APP_NAME', 'The Royal Tribe app'),
        'market_name' => $marketName,
        // Optional colour overrides (hex). Empty keeps the design's royal navy and crown gold.
        'colors' => [
            'navy' => env('BRAND_PRIMARY'),
            'gold' => env('BRAND_ACCENT'),
            'midnight' => env('BRAND_ACCENT_TEXT'),
        ],
    ],

    'tagline' => 'A youth parish of The Redeemed Christian Church of God.',
    'description' => 'A youth parish of The Redeemed Christian Church of God for students, creatives and young professionals.',
    'address' => '11 Lawrence Omagbemi Street, Powerline, Ejigbo, Lagos',
    'sunday_time' => '[Time]',
    'midweek_day' => '[Midweek day]',
    'midweek_time' => '[Time]',
    'handle' => '@[yourhandle]',
    // Optional: Google Maps links that override the ones made from the address.
    'directions_url' => null,
    'map_embed_url' => null,
    'service_length' => '[length]',
    'parking' => '[Parking details]',
    'phone' => null,
    'email' => env('CHURCH_EMAIL'),

    // Members checking themselves in to services. Set in admin › Settings & roles.
    'checkin' => [
        // The venue. In-person check-in only works within `radius` metres of it.
        'latitude' => null,
        'longitude' => null,
        'radius' => 150,
        // Phone locations rougher than this are refused (ask them to step outside or see an usher).
        'max_accuracy' => 200,
        // Also ask for the code on the check-in screen, which changes every minute. GPS alone can be faked.
        'require_code' => true,
        // When check-in opens and closes, in minutes around the service start and end.
        'opens_before' => 30,
        'closes_after' => 30,
        // Watching the stream inside the member's account for this many minutes marks them present online.
        'watch_minutes' => 5,
    ],

    // Welfare: the HOD approves support up to `approval_limit` naira; above that a pastor approves.
    'welfare' => [
        'approval_limit' => 50000,
        'monthly_budget' => null,
    ],

    // Pastoral care: who to check on.
    // Birthday cards: the media unit sets the design and words in its area (Birthdays). Members
    // are celebrated on the day in the community and on their account, unless they opt out.
    'birthday' => [
        'design' => 'royal,neon,balloons,gold,pastel,sunset', // built-in designs and uploads (upload-{id}); each member gets one
        'headline' => 'Happy Birthday',
        'message' => 'Wishing you a new year full of God\'s favour, joy and fruitfulness. The whole Tribe celebrates you today!',
        'verse' => '"The LORD bless you and keep you; the LORD make His face shine upon you." Numbers 6:24-25',
        'community' => true, // post the card in the community on the day
    ],

    // The church library: how long a loan lasts, how many books a member can have (counting
    // reservations), how often they can renew, and how long a reserved copy is held for them.
    // How members are notified, church-wide (admin › Settings & roles › Notifications). Email is
    // the default; WhatsApp needs the WhatsApp Business details in Settings. No text messages.
    'notify' => [
        'email' => true,
        'whatsapp' => false,
        'push' => true,
    ],

    // Automatic reminders, greetings and feedback requests. Staff change all of these on
    // admin › Reminders & greetings. {placeholders} are filled in for each person.
    'reminders' => [
        'service' => [
            'enabled' => true,
            'hours_before' => 2,
            'email' => true, 'whatsapp' => false, 'push' => true,
            'text' => 'Hi {first_name}! {service} is {day} at {time}. We can\'t wait to worship with you. Can\'t make it in person? Join online from the app.',
        ],
        'greeting' => [
            'enabled' => true,
            'minutes_after' => 30,
            'email' => true, 'whatsapp' => false, 'push' => true,
            'text' => 'Thank you for worshipping with us today, {first_name}! We pray the word you heard bears fruit all through the week. Have a blessed week.',
        ],
        'feedback' => [
            'enabled' => true,
            'hours_after' => 3,
            'email' => true, 'whatsapp' => false, 'push' => true,
            'text' => 'How was {service} today, {first_name}? Tell us what blessed you and what we can do better. It takes a minute.',
        ],
        'missed' => [
            'enabled' => true,
            'services_missed' => 2,
            'email' => true, 'whatsapp' => false, 'push' => true,
            'text' => 'Hi {first_name}, we missed you at church! We hope you and your family are well. If there\'s anything we can pray about or help with, just reply. We\'d love to see you this Sunday, or join us online from the app.',
        ],
        'market' => [
            'enabled' => true,
            'days_before' => 7,
            'final' => true,
            'lapsed' => true,
            'email' => true, 'whatsapp' => false, 'push' => true,
            'text' => 'Hi {name}, the {market} subscription for {shop} ends on {end_date} ({days_left}). Renew now so your shop stays on the market.',
        ],
    ],

    'library' => [
        'loan_days' => 14,
        'max_books' => 3,
        'renewals' => 1,
        'collect_days' => 7,
    ],

    // Visits with a pastor: how much notice members must give when booking.
    'appointments' => [
        'notice_hours' => 12,
    ],

    // The media unit's file library. The server's upload limit (PHP upload_max_filesize and
    // post_max_size, and the web server's body size) must be at least this big.
    'media' => [
        'max_upload_mb' => (int) env('MEDIA_MAX_UPLOAD_MB', 500),
    ],

    'care' => [
        // Raise a follow-up when an active member has missed this many Sunday services in a row.
        'absent_after' => 2,
        // Days to call a first-timer, and to welcome a newly approved member.
        'first_timer_days' => 2,
        'new_member_days' => 7,
        // What to say on each kind of call: shown on the follow-up. Edited on Settings & roles.
        'scripts' => [
            'first_timer' => 'Thank them for visiting and ask how they found the service. Ask if they have a prayer request, invite them back this Sunday, and tell them about the house fellowship near them.',
            'second_visit' => "Say how glad you are they came back. Ask if they'd like to join the church family, and tell them about the believers' class and the units they could serve in.",
            'new_member' => "Welcome them to the family. Help them choose a unit and a house fellowship, tell them about the believers' class, and show them the app.",
            'absent' => "Say you've missed them, not that they've been absent. Ask how they and their family are, if anything has happened, and how you can pray. Offer a visit if they'd like one.",
            'other' => 'Listen first. Pray with them, and agree what happens next.',
        ],
        // Email staff each morning about follow-ups assigned to them that are overdue.
        'overdue_digest' => true,
        // Email the pastors a summary of follow-up and visits every Monday morning.
        'weekly_summary' => true,
    ],

    // YouTube broadcasts the app creates once the channel is connected.
    'youtube' => [
        // Create broadcasts this many days ahead for services with online check-in (0 = only by hand).
        'days_ahead' => 7,
        // public or unlisted.
        'privacy' => 'public',
    ],

    // The Watch page player. Set in admin › Settings & roles.
    'live' => [
        'video_id' => null,
        'is_live' => false,
    ],

    // The weekly email (admin › Weekly email). send_at is Lagos time on Mondays.
    'newsletter' => [
        'enabled' => true,
        'send_at' => '07:00',
    ],

    'bank' => [
        'name' => '[Bank name]',
        'account_number' => '[Account number]',
        'account_name' => 'RCCG The Royal Tribe Embassy',
    ],

    'links' => [
        'youtube' => '#',
        'youtube_live' => '#',
        'instagram' => '#',
        'tiktok' => '#',
        'facebook' => '#',
        'x' => '#',
        'whatsapp' => '#',
        'spotify' => '#',
        'apple_podcasts' => '#',
        'audiomack' => '#',
        'app_store' => '#',
        'google_play' => '#',
        'rccg_beliefs' => 'https://www.rccg.org',
    ],

    // The website menu. `route` is a named route; `fragment` jumps to a section of that page.
    // 'desktop' => false keeps a link in the phone menu only, so the bar across the top on
    // computers stays short (the footer links to everything).
    'nav' => [
        ['id' => 'home', 'label' => 'Home', 'route' => 'home'],
        ['id' => 'about', 'label' => 'About', 'route' => 'about'],
        ['id' => 'watch', 'label' => 'Watch', 'route' => 'watch', 'desktop' => false],
        ['id' => 'blog', 'label' => 'Blog', 'route' => 'blog.index'],
        ['id' => 'events', 'label' => 'Events', 'route' => 'events'],
        ['id' => 'gallery', 'label' => 'Gallery', 'route' => 'gallery.index', 'desktop' => false],
        ['id' => 'market', 'label' => $marketName, 'route' => 'market.index'],
        ['id' => 'welfare', 'label' => 'Welfare', 'route' => 'welfare'],
        ['id' => 'prayer', 'label' => 'Prayer', 'route' => 'home', 'fragment' => 'prayer', 'desktop' => false],
    ],

    // Shown in the gold bar above the header. Set to null to hide it.
    'banner' => [
        'text' => 'Royal Youth Convention tickets are open',
        'cta' => 'Register now',
        'route' => 'events',
    ],

];
