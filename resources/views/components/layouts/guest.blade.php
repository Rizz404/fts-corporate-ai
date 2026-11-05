{{--
    Sign-in page for login, password change, and other guest pages: the opening of the office. The reception art
    fills the screen, the AI assistant stands bottom-left, and a card in the middle holds the form.
    Slots: default (form), before (above the card header), head. Props: heading/description appear in the card header.
--}}
@props([
    'title' => null,
    'heading' => null,
    'description' => null,
    'width' => 'md',
])

@php
    $images = app(\App\Modules\Experience\Support\SceneImages::class);
    $backdrop = $images->backdrop(\App\Modules\Experience\Enums\SceneCode::Reception);
    $character = $images->character();
@endphp

<x-layouts.base :title="$title" class="stage-page">
    @isset($head)
        <x-slot:head>{{ $head }}</x-slot:head>
    @endisset

    <div class="auth stage" data-stage data-scene="login">
        <img src="{{ $backdrop }}" alt="" class="stage-image" fetchpriority="high" decoding="async" referrerpolicy="no-referrer">
        <div class="stage-shade"></div>
        <img src="{{ $character }}" alt="{{ __('ui.office.assistant_name') }}" class="stage-character" decoding="async" referrerpolicy="no-referrer">

        <header class="stage-header">
            <x-navigation.brand subtitle />
            <div class="stage-tools">
                <x-navigation.language-switch class="stage-lang" />
            </div>
        </header>

        <main id="main-content" tabindex="-1" class="opening-panel focus:outline-none" data-width="{{ $width === 'lg' ? 'lg' : 'md' }}">
            @if (session('status'))
                <x-ui.alert tone="info" class="mb-4 text-left">{{ session('status') }}</x-ui.alert>
            @endif

            {{ $before ?? '' }}

            @if ($heading !== null)
                <div class="opening-head">
                    <p class="stage-eyebrow">{{ __('ui.brand.subtitle') }}</p>
                    <h1>{{ $heading }}</h1>
                    @if ($description !== null)
                        <p class="opening-tagline">{{ $description }}</p>
                    @endif
                </div>
            @endif

            <div class="opening-form">{{ $slot }}</div>
        </main>

        <footer class="opening-foot">
            &copy; {{ now()->year }} {{ config('corporate.brand.name') }} · {{ __('ui.footer.internal') }}
        </footer>
    </div>
</x-layouts.base>
