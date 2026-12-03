@php
    $user = auth()->user();
    $can = fn (string $area) => $user->canManage($area);
    $count = fn (string $area, callable $query) => $can($area) ? ($query() ?: null) : null;

    // The sidebar from the design, showing only the areas this person's role covers.
    $nav = [
        'OVERVIEW' => [
            ['id' => 'dashboard', 'label' => 'Dashboard', 'route' => 'admin.dashboard'],
            ...($user->isAdmin() ? [['id' => 'reports', 'label' => 'Reports', 'route' => 'admin.reports.index']] : []),
        ],
        'PEOPLE' => [
            ['id' => 'register', 'label' => 'Register someone', 'route' => 'admin.register.index'],
            ['id' => 'members', 'area' => 'members', 'label' => 'Members', 'route' => 'admin.members.index',
                'badge' => $count('members', fn () => \App\Models\Member::where('status', \App\Models\Member::PENDING)->count())],
            ['id' => 'firsttimers', 'area' => 'attendance', 'label' => 'First-timers & follow-up', 'route' => 'admin.first-timers.index',
                'badge' => $count('attendance', fn () => \App\Models\FirstTimer::whereNull('followed_up_at')->count())],
            ['id' => 'care', 'area' => 'care', 'label' => 'Follow-up & care', 'route' => 'admin.care.index',
                'badge' => $count('care', fn () => \App\Models\FollowUp::open()->where(fn ($q) => $q->where('assigned_to', $user->id)->orWhereNull('assigned_to'))->count())],
            ['id' => 'visits', 'area' => 'care', 'label' => 'Visitation', 'route' => 'admin.visits.index',
                'badge' => $count('care', fn () => \App\Models\Visit::planned()->where('scheduled_at', '<=', now()->addDays(7))->whereHas('visitors', fn ($q) => $q->whereKey($user->id))->count())],
            ['id' => 'attendance', 'area' => 'attendance', 'label' => 'Attendance', 'route' => 'admin.attendance.index'],
            ['id' => 'permissions', 'area' => 'permissions', 'label' => 'Workers\' permission', 'route' => 'admin.permissions.index',
                'badge' => $count('permissions', fn () => \App\Models\PermissionRequest::upcoming()->where('status', 'pending')->count())],
            ['id' => 'welfare', 'area' => 'welfare', 'label' => 'Welfare', 'route' => 'admin.welfare',
                'badge' => $count('welfare', fn () => \App\Models\WelfareCase::where('status', 'awaiting_pastor')->count())],
            ['id' => 'units', 'area' => 'units', 'label' => 'Units & fellowships', 'route' => 'admin.units.index',
                'badge' => $count('units', fn () => \App\Models\UnitRequest::where('status', \App\Models\UnitRequest::PENDING)->count())],
            ['id' => 'empowerment', 'area' => 'empowerment', 'label' => 'Youth empowerment', 'route' => 'admin.empowerment.index',
                'badge' => $count('empowerment', fn () => \App\Models\EmpowermentApplication::where('status', 'new')->count())],
            ['id' => 'subscribers', 'area' => 'subscribers', 'label' => 'Weekly email', 'route' => 'admin.subscribers.index'],
        ],
        'MONEY' => [
            ['id' => 'finance', 'area' => 'finance', 'label' => 'Giving', 'route' => 'admin.finance.index'],
            ['id' => 'church-needs', 'area' => 'finance', 'label' => 'Church needs', 'route' => 'admin.church-needs.index',
                'badge' => $count('finance', fn () => \App\Models\ChurchNeedPledge::where('status', 'new')->count())],
            ['id' => 'money', 'label' => 'Record income & spending', 'route' => 'admin.money.index'],
            ['id' => 'income', 'area' => 'expenses', 'label' => 'Income & summary', 'route' => 'admin.income.index',
                'badge' => $count('expenses', fn () => \App\Models\Income::where('status', \App\Models\Income::PENDING)->count())],
            ['id' => 'expenses', 'area' => 'expenses', 'label' => 'Expenses & budgets', 'route' => 'admin.expenses.index',
                'badge' => $count('expenses', fn () => \App\Models\Expense::where('status', \App\Models\Expense::PENDING)->count())],
        ],
        'MARKET' => [
            ['id' => 'market', 'area' => 'market', 'label' => config('church.brand.market_name'), 'route' => 'admin.market.index',
                'badge' => $count('market', fn () => \App\Models\Shop::where('status', \App\Models\Shop::PENDING)->count())],
        ],
        'CONTENT' => [
            ['id' => 'content', 'area' => 'content', 'label' => 'Content & announcements', 'route' => 'admin.content'],
            ['id' => 'blog', 'area' => 'blog', 'label' => 'Blog', 'route' => 'admin.posts.index',
                'badge' => $user->canPublishArticles() ? (\App\Models\Post::where('review', 'pending')->count() ?: null) : null],
            ['id' => 'pages', 'area' => 'content', 'label' => 'Pages (About, home)', 'route' => 'admin.pages.edit', 'params' => ['about']],
            ['id' => 'gallery', 'area' => 'gallery', 'label' => 'Gallery', 'route' => 'admin.gallery.index'],
            ['id' => 'verses', 'area' => 'content', 'label' => 'Bible verses', 'route' => 'admin.verses.index'],
            ['id' => 'tokens', 'area' => 'tokens', 'label' => TokenName::titleOne().' treasury', 'route' => 'admin.tokens.index'],
            ['id' => 'community', 'area' => 'community', 'label' => 'Community', 'route' => 'admin.community.index',
                'badge' => $count('community', fn () => \App\Models\CommunityReport::whereNull('resolved_at')->distinct()->count('community_message_id'))],
            ['id' => 'notices', 'area' => 'notices', 'label' => 'Notice board', 'route' => 'admin.notices.index',
                'badge' => $count('notices', fn () => \App\Models\Notice::where('status', \App\Models\Notice::IN_REVIEW)->count())],
            ['id' => 'live', 'area' => 'sermons', 'label' => 'Sermons & live', 'route' => 'admin.sermons.index'],
            ...(($mediaUnit = \App\Models\Unit::ofKind('media')) ? [['id' => 'media-unit', 'area' => 'sermons', 'label' => 'Media requests & files', 'route' => 'unit.requests.index', 'params' => [$mediaUnit],
                'badge' => \App\Models\MediaRequest::where('status', 'new')->count() ?: null]] : []),
            ['id' => 'media-requests', 'label' => 'Ask the media team', 'route' => 'media-requests.index'],
            ['id' => 'events', 'area' => 'events', 'label' => 'Events & tickets', 'route' => 'admin.events.index'],
            ['id' => 'appointments', 'area' => 'appointments', 'label' => 'Visits with a pastor', 'route' => 'admin.appointments.index',
                'badge' => \App\Models\Appointment::where('status', 'requested')->when(in_array($user->role, ['super', 'pastor'], true), fn ($q) => $q->where('pastor_id', $user->id))->count() ?: null],
            ['id' => 'library', 'area' => 'library', 'label' => 'Library', 'route' => 'admin.library.desk',
                'badge' => \App\Models\BookLoan::where('status', 'requested')->count() + \App\Models\BookLoan::where('status', 'on_loan')->where('due_on', '<', today())->count() ?: null],
            ['id' => 'feedback', 'area' => 'feedback', 'label' => 'Feedback & suggestions', 'route' => 'admin.feedback.index',
                'badge' => \App\Models\Suggestion::where('status', 'new')->count() ?: null],
            ['id' => 'testimonies', 'area' => 'testimonies', 'label' => 'Testimonies', 'route' => 'admin.testimonies.index',
                'badge' => \App\Models\Testimony::where('status', 'pending')->count() ?: null],
            ['id' => 'prayer', 'area' => 'prayer', 'label' => 'Prayer requests', 'route' => 'admin.prayer-requests.index',
                'badge' => $count('prayer', fn () => \App\Models\PrayerRequest::unread()->count())],
            ['id' => 'outreach', 'area' => 'outreach', 'label' => 'Message centre', 'route' => 'admin.outreach.index'],
            ['id' => 'reminders', 'area' => 'reminders', 'label' => 'Reminders & greetings', 'route' => 'admin.reminders.index'],
            ['id' => 'messages', 'area' => 'messages', 'label' => 'Contact messages', 'route' => 'admin.messages.index',
                'badge' => $count('messages', fn () => \App\Models\ContactMessage::whereNull('read_at')->count())],
        ],
        'SYSTEM' => [
            ['id' => 'settings', 'area' => 'settings', 'label' => 'Settings & roles', 'route' => 'admin.settings.edit'],
            ['id' => 'help', 'label' => 'Help centre', 'route' => 'admin.help'],
        ],
    ];
    $nav = collect($nav)
        ->map(fn ($items) => array_values(array_filter($items, fn ($item) => ! isset($item['area']) || $can($item['area']))))
        ->filter()
        ->all();
    $initials = collect(explode(' ', $user->name))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} · Church admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Cinzel:wght@700;800&display=swap">
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
    @include('partials.theme')
    @include('partials.side-state')
</head>
<body class="admin">
    <a class="skip-link" href="#main">Skip to content</a>
    <div class="admin-shell">
        <aside class="side">
            <div class="side__top">
                <a href="{{ route('admin.dashboard') }}" class="side__brand">
                    <span class="side__logo"><img src="{{ asset(config('church.brand.logo')) }}" alt="" width="40" height="38"></span>
                    <span class="side__words"><span class="side__name">{{ config('church.brand.wordmark') }}</span><span class="side__role">Church admin</span></span>
                </a>
                @include('partials.side-controls')
            </div>

            <nav class="side__nav" id="side-nav" aria-label="Admin">
                @foreach ($nav as $group => $items)
                    @php($hasCurrent = collect($items)->contains('id', $active))
                    <div class="side__group" data-side-group="{{ \Illuminate\Support\Str::slug($group) }}" @if ($hasCurrent) data-current @endif>
                    <button type="button" class="side__label side__fold" data-side-fold aria-expanded="true">{{ $group }}<x-icon name="chevron-right" :size="14" /></button>
                    <div class="side__items">
                    @foreach ($items as $item)
                        @if (\Illuminate\Support\Facades\Route::has($item['route']))
                            <a href="{{ route($item['route'], $item['params'] ?? []) }}" class="side__link" @if ($item['id'] === $active) aria-current="page" @endif>
                                {{ $item['label'] }}
                                @if ($item['badge'] ?? null)
                                    <span class="side__badge"><span class="sr-only">to do: </span>{{ $item['badge'] }}</span>
                                @endif
                            </a>
                        @else
                            <span class="side__link side__link--soon">{{ $item['label'] }} <span class="side__soon">SOON</span></span>
                        @endif
                    @endforeach
                    </div>
                    </div>
                @endforeach
            </nav>

            <div class="side__user">
                <span class="avatar side__avatar">{{ $initials }}</span>
                <span class="side__who"><strong>{{ $user->name }}</strong>{{ $user->roleName() }}</span>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="side__signout" aria-label="Sign out"><x-icon name="sign-out" :size="18" /></button>
                </form>
            </div>
        </aside>
        @include('partials.side-reopen')

        <main id="main" class="admin-main">
            @yield('content')
        </main>
    </div>
    @include('admin.partials.help-panel')
    @include('partials.notify')
</body>
</html>
