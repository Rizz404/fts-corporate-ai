import { createNarrator } from './narrator.js';
import { createSound } from './sound.js';
import { sceneLinkFromClick } from './shared/navigation.js';

const THINK_MS = 450;
const TYPE_MAX_MS = 2800;
const TYPE_MIN_STEP_MS = 12;
const TYPE_MAX_STEP_MS = 32;
// stage.css keeps its exit animations at or below these holds.
const EXIT_PLAIN_MS = 320;
const EXIT_SOUND_MS = 560;
const EXIT_TOUR_MS = 820;

function storageKey(userId, name) {
    return `fts-office:${userId ?? 'guest'}:${name}`;
}

function readPreference(key) {
    try {
        return window.localStorage.getItem(key);
    } catch {
        return null;
    }
}

function writePreference(key, value) {
    try {
        window.localStorage.setItem(key, value);
    } catch {
        // Private mode or blocked storage: the preference just isn't remembered.
    }
}

function prefersReducedMotion() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function stageElement() {
    return document.querySelector('.stage');
}

/**
 * The AI presenter on a full-screen stage. It types the scene's greeting
 * after a short "thinking" beat, optionally reads it aloud, and walks the
 * user to the next room: the stage eases out while a short tour line says
 * where the assistant is going. The full text is always in the HTML and
 * links keep working without JS. Only UI preferences (sound) are stored,
 * namespaced per user; never messages, tickets, or personal data.
 *
 * config: { userId, intro, lang }
 */
export function officeStage(config = {}) {
    return {
        narratorSupported: false,
        speaking: false,
        voice: false,
        soundOn: false,
        thinking: false,
        typing: false,
        typed: config.intro ?? '',
        narrator: null,
        sound: null,
        onClick: null,
        onPageShow: null,
        typeTimer: null,
        leaving: false,

        init() {
            this.narrator = createNarrator();
            this.sound = createSound();
            this.narratorSupported = this.narrator.supported;
            this.soundOn = this.sound.supported && readPreference(storageKey(config.userId, 'sound')) === 'on';

            this.onClick = (event) => this.handleClick(event);
            this.onPageShow = (event) => {
                if (event.persisted) {
                    this.resetLeaving();
                }
            };
            document.addEventListener('click', this.onClick);
            window.addEventListener('pageshow', this.onPageShow);

            this.readyWhenImageLoads();
            this.startTyping();
        },

        destroy() {
            document.removeEventListener('click', this.onClick);
            window.removeEventListener('pageshow', this.onPageShow);
            window.clearTimeout(this.typeTimer);
            this.narrator?.stop();
            this.sound?.close();
        },

        /** Hides the "getting ready" loader once the scene image is in. */
        readyWhenImageLoads() {
            const stage = stageElement();
            const loader = stage?.querySelector('[data-stage-loader]');
            const image = stage?.querySelector('.stage-image');
            const ready = () => loader?.classList.add('is-ready');

            if (!image || image.complete) {
                ready();

                return;
            }
            image.addEventListener('load', ready, { once: true });
            image.addEventListener('error', ready, { once: true });
        },

        // ----- typed greeting and voice --------------------------------------

        /** The text appears after a short "thinking" beat, character by character. */
        startTyping() {
            window.clearTimeout(this.typeTimer);
            const full = config.intro ?? '';
            this.thinking = false;
            this.typing = false;

            if (full === '' || prefersReducedMotion()) {
                this.typed = full;

                return;
            }

            const characters = Array.from(full);
            const step = Math.min(TYPE_MAX_STEP_MS, Math.max(TYPE_MIN_STEP_MS, TYPE_MAX_MS / characters.length));
            let shown = 0;

            this.typed = '';
            this.thinking = true;

            const tick = () => {
                shown += 1;
                this.typed = characters.slice(0, shown).join('');
                if (shown >= characters.length) {
                    this.typing = false;

                    return;
                }
                this.typeTimer = window.setTimeout(tick, step);
            };

            this.typeTimer = window.setTimeout(() => {
                this.thinking = false;
                this.typing = true;
                if (this.voice) {
                    this.speakNow();
                }
                tick();
            }, THINK_MS);
        },

        skipTyping() {
            window.clearTimeout(this.typeTimer);
            this.thinking = false;
            this.typing = false;
            this.typed = config.intro ?? '';
        },

        speakNow() {
            this.speaking = this.narrator.speak(config.intro ?? '', config.lang ?? 'id-ID', {
                onEnd: () => {
                    this.speaking = false;
                },
            });
            if (!this.speaking) {
                this.voice = false;
            }
        },

        toggleNarrator() {
            if (this.voice || this.speaking) {
                this.voice = false;
                this.narrator.stop();
                this.speaking = false;

                return;
            }
            this.voice = true;
            this.speakNow();
        },

        toggleSound() {
            this.soundOn = !this.soundOn;
            writePreference(storageKey(config.userId, 'sound'), this.soundOn ? 'on' : 'off');
            if (this.soundOn) {
                this.sound.unlock();
                this.sound.play('toggle');
            }
        },

        // ----- walking to the next room --------------------------------------

        handleClick(event) {
            const url = sceneLinkFromClick(event);
            if (!url || this.leaving) {
                return;
            }
            event.preventDefault();
            this.leaving = true;
            this.narrator.stop();

            const reducedMotion = prefersReducedMotion();
            const line = event.target.closest('a[href]')?.dataset.tourLine ?? '';
            const tour = stageElement()?.querySelector('[data-stage-tour]');

            if (line !== '' && tour) {
                tour.textContent = line;
                tour.classList.add('is-visible');
            }
            if (this.soundOn) {
                this.sound.play('enter');
            }
            if (!reducedMotion) {
                stageElement()?.classList.add('is-leaving');
            }

            const hold = reducedMotion ? 0 : line !== '' ? EXIT_TOUR_MS : this.soundOn ? EXIT_SOUND_MS : EXIT_PLAIN_MS;
            window.setTimeout(() => window.location.assign(url.href), hold);
        },

        resetLeaving() {
            this.leaving = false;
            const stage = stageElement();
            stage?.classList.remove('is-leaving');
            stage?.querySelector('[data-stage-tour]')?.classList.remove('is-visible');
        },
    };
}

/**
 * Decorative image with a fallback: flags failure even when the error
 * happened before Alpine initialised.
 */
export function sceneImage() {
    return {
        failed: false,

        init() {
            const image = this.$refs.image;
            if (image && image.complete && image.naturalWidth === 0) {
                this.failed = true;
            }
        },
    };
}
