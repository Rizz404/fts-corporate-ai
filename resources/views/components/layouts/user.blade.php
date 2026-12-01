{{--
    Employee office frame: one fixed, non-scrolling stage (same composition as Cafe AI). The scene art fills the
    screen, the AI assistant stands bottom-left, the room board runs along the bottom, the page content sits in a
    panel on the right, and the chat slides in as a drawer from the right.
    Slots: default (panel content; none = no panel, e.g. the reception), welcome (the speech card), flash (alerts),
    chat (drawer body), head.
    Props: scene (css hook), sceneLabel (copilot context chip), backdrop/character (image URLs; default to the
    reception art), characterName, avatar (face image for the drawer header), stage (config for the officeStage
    Alpine component), navItems (the room board), adminHref (account menu link when allowed).
--}}
@props([
    'title' => null,
    'navItems' => [],
    'adminHref' => null,
    'scene' => 'default',
    'sceneLabel' => null,
    'backdrop' => null,
    'character' => null,
    'characterName' => null,
    'avatar' => null,
    'stage' => [],
])

@php
    $images = app(\App\Modules\Experience\Support\SceneImages::class);
    $backdrop ??= $images->backdrop(\App\Modules\Experience\Enums\SceneCode::Reception);
    $character ??= $images->character();
    $characterName ??= __('ui.office.assistant_name');
    $avatar ??= $character;
@endphp

<x-layouts.base :title="$title" class="stage-page">
    @isset($head)
        <x-slot:head>{{ $head }}</x-slot:head>
    @endisset

    <div
        x-data="userShell"
        x-bind:class="{ 'is-copilot-open': chatOpen, 'is-busy': aiBusy }"
        class="ws stage"
        data-stage
        data-ai-watch-speaking=".narrator.is-speaking"
        data-scene="{{ $scene }}"
    >
        <div x-data="officeStage(@js($stage))" class="ws-inner" x-bind:class="{ 'is-speaking': speaking || typing }">
            <div class="stage-loader" data-stage-loader role="status">
                <span class="stage-monogram" aria-hidden="true"><x-ui.icon name="sparkles" /></span>
                <p>{{ __('ui.office.stage.loading') }}</p>
            </div>

            <img src="{{ $backdrop }}" alt="" class="stage-image" fetchpriority="high" decoding="async" referrerpolicy="no-referrer">
            <div class="stage-shade"></div>
            <img src="{{ $character }}" alt="{{ $characterName }}" class="stage-character" decoding="async" referrerpolicy="no-referrer">
            <p class="stage-tour" data-stage-tour role="status"></p>

            <header class="stage-header">
                <x-navigation.brand subtitle :href="route('office.reception')" />

                <div class="stage-tools">
                    <button
                        type="button"
                        x-on:click="toggleSound()"
                        aria-pressed="false"
                        x-bind:aria-pressed="soundOn"
                        class="sound-toggle focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                    >
                        <x-ui.icon name="speaker-x-mark" size="sm" x-show="! soundOn" />
                        <x-ui.icon name="speaker-wave" size="sm" x-show="soundOn" x-cloak />
                        <span class="sr-only" x-text="soundOn ? @js(__('ui.office.sound_on')) : @js(__('ui.office.sound_off'))">{{ __('ui.office.sound_off') }}</span>
                    </button>

                    <x-navigation.language-switch class="stage-lang" />
                    <span class="stage-pill"><x-navigation.notification-bell /></span>
                    @auth
                        <span class="stage-pill"><x-navigation.account-menu :admin-href="$adminHref" /></span>
                    @endauth
                </div>
            </header>

            {{ $flash ?? '' }}

            {{ $welcome ?? '' }}

            @if ($navItems !== [])
                <aside class="stage-menu" aria-label="{{ __('ui.nav.office') }}">
                    <p class="stage-eyebrow">{{ __('ui.office.stage.explore') }}</p>
                    <span class="stage-menu-footer">{{ config('corporate.brand.short_name') }} · AI</span>
                    <nav class="stage-navigation">
                        @foreach ($navItems as $item)
                            @php
                                $href = $item['href'] ?? null;
                                $walk = isset($item['code']) && \Illuminate\Support\Facades\Lang::has('ui.office.stage.walk.'.$item['code'])
                                    ? __('ui.office.stage.walk.'.$item['code'])
                                    : null;
                            @endphp
                            <{{ $href !== null ? 'a' : 'span' }}
                                @if ($href !== null) href="{{ $href }}" @else aria-disabled="true" title="{{ __('ui.nav.soon') }}" @endif
                                @if ($walk) data-tour-line="{{ $walk }}" @endif
                                @if (! empty($item['active'])) aria-current="page" @endif
                            >
                                <span class="nav-icon">@if (! empty($item['icon']))<x-ui.icon :name="$item['icon']" />@endif</span>
                                <span>{{ $item['label'] }}</span>
                                @if ($href === null)<span class="sr-only">({{ __('ui.nav.soon') }})</span>@endif
                            </{{ $href !== null ? 'a' : 'span' }}>
                        @endforeach
                    </nav>
                </aside>
            @endif

            @if (trim((string) $slot) !== '')
                <main id="main-content" tabindex="-1" class="stage-content @container">
                    {{ $slot }}
                </main>
            @endif

            @isset($chat)
                <button
                    type="button"
                    id="chat-trigger"
                    x-on:click="$dispatch('chat:open')"
                    aria-controls="chat-dock"
                    aria-expanded="false"
                    x-bind:aria-expanded="chatOpen"
                    class="chat-launcher focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                >
                    <span class="chat-launcher-dot" aria-hidden="true"></span>
                    <span>{{ __('ui.chat.ask_ai') }}</span>
                    <kbd class="kbd" aria-hidden="true" x-text="shortcut">Ctrl K</kbd>
                </button>
            @endisset
        </div>

        @isset($chat)
            <section
                id="chat-dock"
                x-on:keydown.escape.prevent.stop="closeChat()"
                aria-labelledby="chat-dock-title"
                class="ws-copilot"
            >
                <div class="ws-copilot-inner">
                    <div class="copilot-head">
                        <span x-data="sceneImage" class="copilot-avatar">
                            <img
                                x-ref="image"
                                src="{{ $avatar }}"
                                alt=""
                                decoding="async"
                                referrerpolicy="no-referrer"
                                x-show="! failed"
                                x-on:error="failed = true"
                            >
                            <x-ui.icon name="sparkles" x-show="failed" x-cloak />
                            <i class="status-dot" aria-hidden="true"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <h2 id="chat-dock-title" class="truncate font-display text-section-title font-semibold tracking-tight">{{ __('ui.chat.title') }}</h2>
                            <div class="mt-0.5 flex flex-wrap items-center gap-2">
                                <span class="text-caption text-muted" x-text="aiBusy ? @js(__('ui.chat.thinking')) : @js(__('ui.chat.online'))">{{ __('ui.chat.online') }}</span>
                                @if ($sceneLabel)
                                    <span class="context-chip"><x-ui.icon name="squares-2x2" size="sm" class="size-3!" />{{ $sceneLabel }}</span>
                                @endif
                            </div>
                        </div>
                        <button
                            type="button"
                            x-on:click="closeChat()"
                            class="icon-btn focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                        >
                            <x-ui.icon name="x-mark" :label="__('ui.chat.close')" />
                        </button>
                    </div>
                    <div class="flex min-h-0 flex-1 flex-col">{{ $chat }}</div>
                </div>
            </section>
        @endisset
    </div>
</x-layouts.base>
