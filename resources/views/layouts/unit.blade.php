@php
    $user = auth()->user();
    // Leaders see the whole unit area; media team members only see the media tools.
    $nav = $user->can('lead-unit', $unit) ? [
        ['id' => 'overview', 'label' => 'Overview', 'route' => 'unit.show'],
        ['id' => 'members', 'label' => 'Members', 'route' => 'unit.members'],
        ['id' => 'follow-ups', 'label' => 'Follow-up', 'route' => 'unit.follow-ups'],
        ['id' => 'attendance', 'label' => 'Attendance', 'route' => 'unit.attendance'],
        ['id' => 'permissions', 'label' => 'Permission', 'route' => 'unit.permissions', 'badge' => \App\Models\PermissionRequest::forUnits([$unit->id])->upcoming()->where('status', 'pending')->count() ?: null],
        ['id' => 'meetings', 'label' => 'Meetings', 'route' => 'unit.meetings.index'],
        ['id' => 'rota', 'label' => 'Rota', 'route' => 'unit.rota'],
        ['id' => 'messages', 'label' => 'Messages', 'route' => 'unit.messages'],
    ] : [];
    if ($unit->isWelfare() && $user->can('manage-welfare', $unit)) {
        $nav[] = ['id' => 'welfare', 'label' => 'Welfare cases', 'route' => 'unit.welfare.index'];
        $nav[] = ['id' => 'packages', 'label' => 'Welfare packages', 'route' => 'unit.welfare.packages.index'];
        $nav[] = ['id' => 'celebrations', 'label' => 'Celebrations', 'route' => 'unit.welfare.celebrations'];
        $nav[] = ['id' => 'welfare-page', 'label' => 'Welfare page', 'route' => 'unit.welfare.page'];
        $nav[] = ['id' => 'welfare-responses', 'label' => 'Offers & messages', 'route' => 'unit.welfare.responses', 'badge' => \App\Models\WelfareResponse::where('status', 'new')->count() ?: null];
    }
    if ($unit->isTraining() && $user->can('teach', $unit)) {
        $nav[] = ['id' => 'training', 'label' => 'Classes', 'route' => 'unit.training.index'];
        if ($user->can('manage-training', $unit)) {
            $nav[] = ['id' => 'training-needs', 'label' => 'Who needs what', 'route' => 'unit.training.needs'];
            $nav[] = ['id' => 'training-courses', 'label' => 'Courses', 'route' => 'unit.training.courses'];
            $nav[] = ['id' => 'training-report', 'label' => 'Attendance report', 'route' => 'unit.training.report'];
        }
    }
    if ($unit->isMedia() && $user->can('media-team', $unit)) {
        $nav[] = ['id' => 'equipment', 'label' => 'Equipment', 'route' => 'unit.equipment.index'];
        $nav[] = ['id' => 'setup', 'label' => 'Service setup & streaming', 'route' => 'unit.setup.index'];
        $nav[] = ['id' => 'studio', 'label' => 'Live studio', 'route' => 'unit.studio.index'];
        $nav[] = ['id' => 'requests', 'label' => 'Requests', 'route' => 'unit.requests.index', 'badge' => \App\Models\MediaRequest::where('status', 'new')->count() ?: null];
        $nav[] = ['id' => 'library', 'label' => 'File library', 'route' => 'unit.library.index'];
        $nav[] = ['id' => 'birthdays', 'label' => 'Birthday cards', 'route' => 'unit.birthdays.index'];
        $nav[] = ['id' => 'social', 'label' => 'Social media', 'route' => 'unit.social.index'];
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} · {{ $unit->name }}</title>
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
                <a href="{{ $nav ? route($nav[0]['route'], $unit) : route('account') }}" class="side__brand">
                    <span class="side__logo"><img src="{{ asset(config('church.brand.logo')) }}" alt="" width="40" height="38"></span>
                    <span class="side__words"><span class="side__name">{{ $unit->name }}</span><span class="side__role">{{ $unit->isLedBy($user->member) ? ($unit->hod_member_id === $user->member?->id ? 'Head of department' : 'Assistant HOD') : ($user->member?->unit_id === $unit->id ? 'Team member' : 'Unit area') }}</span></span>
                </a>
                @include('partials.side-controls')
            </div>
            <nav class="side__nav" id="side-nav" aria-label="{{ $unit->name }}">
                @foreach ($nav as $item)
                    <a href="{{ route($item['route'], $unit) }}" class="side__link" @if ($item['id'] === $active) aria-current="page" @endif>{{ $item['label'] }}@if ($item['badge'] ?? null) <span class="side__badge"><span class="sr-only">new: </span>{{ $item['badge'] }}</span>@endif</a>
                @endforeach
                <a href="{{ route('account') }}" class="side__link">My account</a>
                @if (! $unit->isMedia() && $user->can('request-media'))
                    <a href="{{ route('media-requests.index') }}" class="side__link">Ask the media team</a>
                @endif
                @if ($user->isStaff())
                    <a href="{{ route('admin.dashboard') }}" class="side__link">Church admin</a>
                @endif
            </nav>
            <div class="side__user">
                @php($displayName = $user->member?->name ?? $user->name)
                <span class="avatar side__avatar">{{ mb_strtoupper(mb_substr($displayName, 0, 1)) }}</span>
                <span class="side__who"><strong>{{ $displayName }}</strong>{{ $unit->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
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
    @include('partials.notify')
</body>
</html>
