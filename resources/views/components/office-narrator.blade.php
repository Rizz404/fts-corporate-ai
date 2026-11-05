{{--
    The AI assistant "speaking" a short intro for the scene: avatar, name, a typed line (officeStage), skip and
    read-aloud buttons, and the topics she can help with. Must sit inside the officeStage Alpine scope.
    The full text is always in the HTML (screen readers get it as is; the typed copy is visual only).
--}}
@props([
    'scene',
])

<div {{ $attributes->class('narrator') }} x-bind:class="{ 'is-speaking': speaking, 'is-typing': typing }">
    <span x-data="sceneImage" class="narrator-avatar" aria-hidden="true">
        <img
            x-ref="image"
            src="{{ $scene->characterUrl }}"
            alt=""
            decoding="async"
            referrerpolicy="no-referrer"
            x-show="! failed"
            x-on:error="failed = true"
        >
        <x-ui.icon name="sparkles" x-show="failed" x-cloak />
    </span>

    <div class="narrator-bubble">
        <p class="narrator-name" aria-hidden="true">
            <span>{{ $scene->characterName }}</span>
            <span class="narrator-wave"><i></i><i></i><i></i><i></i><i></i></span>
            <span class="thinking-dots" x-show="thinking" x-cloak><i style="--i: 0"></i><i style="--i: 1"></i><i style="--i: 2"></i></span>
        </p>

        <p class="sr-only">{{ $scene->intro }}</p>
        <p class="narrator-text ai-text" aria-hidden="true" data-pending x-init="$el.removeAttribute('data-pending')" x-text="typed">{{ $scene->intro }}</p>

        <div class="narrator-actions">
            <button type="button" class="focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus" x-show="thinking || typing" x-cloak x-on:click="skipTyping()">{{ __('ui.office.skip') }}</button>
            <button
                type="button"
                class="focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                x-show="narratorSupported"
                x-cloak
                x-on:click="toggleNarrator()"
                aria-pressed="false"
                x-bind:aria-pressed="voice"
            >
                <span x-text="voice ? @js(__('ui.office.narrator_stop')) : @js(__('ui.office.narrator_play'))">{{ __('ui.office.narrator_play') }}</span>
            </button>
        </div>

        @if ($scene->suggestedTopics !== [])
            <ul class="prompts" aria-label="{{ __('ui.office.suggested_topics') }}">
                @foreach ($scene->suggestedTopics as $topic)
                    <li>
                        <button
                            type="button"
                            class="prompt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                            x-on:click="$dispatch('chat:ask', { message: {{ \Illuminate\Support\Js::from($topic) }} })"
                        >
                            <x-ui.icon name="sparkles" size="sm" />
                            <span>{{ $topic }}</span>
                        </button>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
