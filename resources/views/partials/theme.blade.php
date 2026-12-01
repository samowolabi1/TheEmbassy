{{-- Favicon, browser theme colour and any brand colour overrides from config/church.php. --}}
<link rel="icon" href="{{ asset(config('church.brand.logo')) }}">
@php
    // Only plain hex colours get through, so a bad value can't inject CSS.
    $overrides = collect(config('church.brand.colors'))
        ->filter(fn ($hex) => is_string($hex) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $hex));
@endphp
<meta name="theme-color" content="{{ $overrides->get('navy', '#0b2463') }}">
@if ($overrides->isNotEmpty())
    <style>:root { @foreach ($overrides as $name => $hex) --{{ $name }}: {{ $hex }}; @endforeach
        {{-- Another accent colour: shade the gold surfaces from it, the way the logo's gold shades. --}}
        @if ($overrides->has('gold')) --gold-deep: {{ \App\Support\Colour::mix($overrides['gold'], '#000000', 0.14) }}; --gold-light: {{ \App\Support\Colour::mix($overrides['gold'], '#ffffff', 0.1) }}; @endif }</style>
@endif
