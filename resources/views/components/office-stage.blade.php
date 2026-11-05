{{--
    Office scene composed inside x-layouts.user (the full-screen stage). All data comes from SceneData.
    The reception is the home: a speech card with the assistant's greeting above the room board. Every other
    room shows its page content (default slot) in a panel on the right, headed by the assistant's intro.
    Optional slot: chat.
--}}
@props([
    'scene',
    'adminHref' => null,
])

@php
    $code = $scene->code->value;
    $isReception = $scene->code === \App\Modules\Experience\Enums\SceneCode::Reception;
    $firstName = auth()->user() ? \Illuminate\Support\Str::before(trim(auth()->user()->name), ' ') : null;
    $brand = (string) config('corporate.brand.name');
    $brandHead = \Illuminate\Support\Str::before($brand, ' ');
    $brandTail = trim(\Illuminate\Support\Str::after($brand, ' '));

    $stageConfig = [
        'userId' => auth()->id(),
        'intro' => $scene->intro,
        'lang' => $scene->speechLang(),
    ];
@endphp

<x-layouts.user
    :title="$scene->title"
    :nav-items="$scene->menu"
    :admin-href="$adminHref"
    :scene="$code"
    :scene-label="$scene->title"
    :backdrop="$scene->backdropUrl"
    :character="$scene->characterUrl"
    :character-name="$scene->characterName"
    :avatar="$scene->characterUrl"
    :stage="$stageConfig"
>
    @if (session('status'))
        <x-slot:flash>
            <div class="ws-flash">
                <x-ui.alert tone="success" dismissible>{{ session('status') }}</x-ui.alert>
            </div>
        </x-slot:flash>
    @endif

    @if ($isReception)
        <x-slot:welcome>
            <section id="main-content" tabindex="-1" class="stage-welcome" aria-labelledby="scene-title">
                <p class="stage-eyebrow">{{ $firstName ? __('ui.office.welcome', ['name' => $firstName]) : __('ui.brand.subtitle') }}</p>
                <h1 id="scene-title">
                    <span class="sr-only">{{ $scene->title }}: </span>{{ $brandHead }}@if ($brandTail !== '') <em>{{ $brandTail }}</em>@endif
                </h1>
                <p class="stage-welcome-tagline">{{ __('ui.tagline') }}</p>
                <x-office-narrator :scene="$scene" class="narrator-on-stage" />
            </section>
        </x-slot:welcome>
    @else
        <x-office-narrator :scene="$scene" class="narrator-inline" />

        <header class="stage-content-head">
            <p class="stage-eyebrow">{{ __('ui.office.explore') }}</p>
            <h1 id="scene-title">{{ $scene->title }}</h1>
        </header>

        <div class="stage-content-body">{{ $slot }}</div>
    @endif

    <x-slot:chat>
        @isset($chat)
            {{ $chat }}
        @else
            <x-office-chat :scene="$scene" />
        @endisset
    </x-slot:chat>

    <x-slot:head>
        <script type="application/json" id="office-context">@json($scene->context)</script>
        <noscript><style>.ai-text[data-pending] { opacity: 1; }</style></noscript>
    </x-slot:head>
</x-layouts.user>
