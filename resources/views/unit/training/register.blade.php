@extends('layouts.unit', ['title' => 'Register', 'active' => 'training'])

@section('content')
    <header class="page-head">
        <div class="stack" style="gap: 4px">
            <span class="page-head__sub"><a href="{{ route('unit.training.show', [$unit, $class]) }}">{{ $class->title }}</a></span>
            <h1>Register: {{ $session->starts_at->format('D j M') }}</h1>
            <span class="page-head__sub">{{ $session->starts_at->format('g:i A') }}@if ($session->topic) · {{ $session->topic }}@endif · Tick everyone who's here.</span>
        </div>
    </header>

    <section class="box">
        @if ($students->isEmpty())
            <p class="empty-state">No students in this class yet.</p>
        @else
            <form method="POST" action="{{ route('unit.training.register.save', [$unit, $session]) }}" class="form">
                @csrf
                <div class="register-list">
                    @foreach ($students as $e)
                        <label class="register-row">
                            <input type="checkbox" name="present[]" value="{{ $e->member_id }}" @checked($session->present->contains('id', $e->member_id))>
                            <span>{{ $e->member->name }}</span>
                        </label>
                    @endforeach
                </div>
                <div class="actions">
                    <button type="submit" class="btn btn--gold">Save register</button>
                    <button type="button" class="btn btn--outline" data-tick-all>Tick everyone</button>
                </div>
            </form>
            <script>
                document.querySelector('[data-tick-all]')?.addEventListener('click', () => document.querySelectorAll('.register-row input').forEach((i) => (i.checked = true)));
            </script>
        @endif
    </section>
@endsection
