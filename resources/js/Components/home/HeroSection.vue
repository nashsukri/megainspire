<script setup>
/**
 * Homepage hero: a full-picture banner that slides between up to five pictures (InspireONE banners,
 * then the business divisions and Event Consultancy). The headline and buttons stay in place; the
 * picture strip lets visitors pick a slide. Autoplay pauses on hover/focus, when the tab is hidden,
 * with the pause button, and is off for visitors who prefer reduced motion (WCAG 2.2.2).
 */
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import Link from '@/Components/ui/LocaleLink.vue';
import { useTrans } from '@/composables/useTrans';
import { nextIndex, prevIndex, swipeDirection } from '@/lib/carousel';
import WaveText from '../ui/WaveText.vue';
import AppButton from '../ui/AppButton.vue';
import Icon from '../ui/Icon.vue';

const props = defineProps({
    section: { type: Object, required: true },
    slides: { type: Array, default: () => [] },
});

const INTERVAL = 6500;
const { t } = useTrans();

const content = computed(() => props.section.content ?? {});
const lines = computed(() => (content.value.headline_lines?.length ? content.value.headline_lines : [props.section.title]));
const count = computed(() => props.slides.length);
const active = ref(0);
const current = computed(() => props.slides[active.value] ?? null);

// Load pictures lazily: the first at once, others once shown or about to be shown.
const visited = ref(new Set([0, 1]));
watch(active, (i) => {
    visited.value = new Set([...visited.value, i, nextIndex(i, count.value)]);
});

const userPaused = ref(false);
const hovering = ref(false);
const focusWithin = ref(false);
const hidden = ref(false);
const reducedMotion = ref(false);
const playing = computed(
    () => count.value > 1 && !userPaused.value && !hovering.value && !focusWithin.value && !hidden.value && !reducedMotion.value,
);

let timer = null;
function restart() {
    clearInterval(timer);
    timer = null;
    if (playing.value) timer = setInterval(() => (active.value = nextIndex(active.value, count.value)), INTERVAL);
}
watch([playing, active], restart);

function go(i) {
    active.value = i;
}
const next = () => go(nextIndex(active.value, count.value));
const prev = () => go(prevIndex(active.value, count.value));

function onKeydown(event) {
    if (event.key === 'ArrowRight') next();
    else if (event.key === 'ArrowLeft') prev();
    else return;
    event.preventDefault();
}

let start = null;
function onPointerDown(event) {
    if (event.pointerType !== 'mouse') start = { x: event.clientX, y: event.clientY };
}
function onPointerUp(event) {
    if (!start) return;
    const dir = swipeDirection(event.clientX - start.x, event.clientY - start.y);
    start = null;
    if (dir === 1) next();
    if (dir === -1) prev();
}

function onVisibility() {
    hidden.value = document.hidden;
}
let motionQuery = null;
const onMotion = () => (reducedMotion.value = motionQuery.matches);

onMounted(() => {
    motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
    onMotion();
    motionQuery.addEventListener('change', onMotion);
    document.addEventListener('visibilitychange', onVisibility);
    restart();
});
onBeforeUnmount(() => {
    clearInterval(timer);
    motionQuery?.removeEventListener('change', onMotion);
    document.removeEventListener('visibilitychange', onVisibility);
});

const pad = (n) => String(n).padStart(2, '0');
const controlClass =
    'flex size-9 items-center justify-center rounded-full bg-white/10 text-white ring-1 ring-white/20 transition hover:bg-white/20 hover:ring-white/40';
</script>

<template>
    <section
        class="relative isolate overflow-hidden bg-ink-950"
        aria-labelledby="hero-heading"
        @mouseenter="hovering = true"
        @mouseleave="hovering = false"
        @pointerdown="onPointerDown"
        @pointerup="onPointerUp"
    >
        <!-- Full-picture background: one layer per slide, cross-fading -->
        <div class="absolute inset-0 -z-10" aria-hidden="true">
            <template v-if="count">
                <div
                    v-for="(slide, i) in slides"
                    :key="slide.key"
                    :class="['absolute inset-0 transition-opacity duration-1000 ease-out', i === active ? 'opacity-100' : 'opacity-0']"
                >
                    <picture v-if="visited.has(i)">
                        <source v-if="slide.image_mobile" media="(max-width: 767px)" :srcset="slide.image_mobile" />
                        <img
                            :src="slide.image"
                            :srcset="slide.image_srcset || undefined"
                            sizes="100vw"
                            alt=""
                            :fetchpriority="i === 0 ? 'high' : 'auto'"
                            :loading="i === 0 ? 'eager' : 'lazy'"
                            :class="['h-full w-full object-cover', i === active ? 'motion-safe:animate-[hero-zoom_9s_ease-out_forwards]' : '']"
                        />
                    </picture>
                </div>
            </template>
            <svg v-else class="h-full w-full" viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice">
                <defs>
                    <linearGradient id="hero-pink" x1="0" y1="1" x2="1" y2="0">
                        <stop offset="0" stop-color="#FF2B83" />
                        <stop offset="1" stop-color="#E0006F" />
                    </linearGradient>
                </defs>
                <rect width="1440" height="900" fill="#111113" />
                <path d="M1360 0H1440V120L1130 900H1050z" fill="url(#hero-pink)" />
                <path d="M1440 420V900H1290z" fill="#FF2B83" fill-opacity="0.9" />
            </svg>
            <!-- Keep the headline readable over any picture -->
            <div class="absolute inset-0 bg-gradient-to-r from-ink-950/95 via-ink-950/75 to-ink-950/20" />
            <div class="absolute inset-0 bg-gradient-to-t from-ink-950/90 via-ink-950/10 to-transparent" />
            <!-- Brand stripe -->
            <div class="absolute inset-y-0 right-0 hidden w-[22%] lg:block">
                <div class="absolute inset-y-0 right-[38%] w-3 -skew-x-[18deg] bg-pink-400/80" />
                <div class="absolute inset-y-0 right-[30%] w-1 -skew-x-[18deg] bg-white/30" />
            </div>
        </div>

        <div
            class="container-site grid min-h-[40rem] items-end gap-12 py-16 sm:py-20 lg:min-h-[min(calc(100svh-7.5rem),52rem)] lg:grid-cols-12 lg:gap-10 lg:py-16"
        >
            <div class="max-w-3xl self-center lg:col-span-7">
                <p v-if="content.eyebrow" class="eyebrow text-pink-400"><WaveText :text="content.eyebrow" :step="18" /></p>
                <h1 id="hero-heading" class="mt-6 text-[2.6rem] leading-[1.05] font-extrabold text-white sm:text-6xl lg:text-[4.25rem]">
                    <span v-for="(line, i) in lines" :key="i" :class="['block', i === lines.length - 1 ? 'text-pink-400' : '']"
                        ><WaveText :text="line" :delay="300 + i * 380"
                    /></span>
                </h1>
                <p v-if="section.subtitle" class="mt-8 max-w-xl text-xl font-medium text-white sm:text-2xl">
                    <WaveText :text="section.subtitle" by="word" :delay="300 + lines.length * 380 + 250" />
                </p>
                <p v-if="section.body" class="mt-4 max-w-xl text-lg leading-relaxed text-ink-100">{{ section.body }}</p>

                <div v-if="content.ctas?.length" class="mt-10 flex flex-col gap-4 sm:flex-row">
                    <AppButton
                        v-for="(cta, i) in content.ctas"
                        :key="cta.href"
                        :href="cta.href"
                        :variant="cta.variant || (i === 0 ? 'primary' : 'outline-light')"
                        size="lg"
                        :icon="i === 0 ? 'arrow-right' : null"
                    >
                        {{ cta.label }}
                    </AppButton>
                </div>

                <ul
                    v-if="content.highlights?.length"
                    class="mt-10 flex flex-wrap items-center gap-x-6 gap-y-3 font-display text-sm font-semibold tracking-[0.2em] text-white uppercase"
                >
                    <li v-for="(item, i) in content.highlights" :key="item" class="flex items-center gap-6">
                        <span>{{ item }}</span>
                        <span v-if="i < content.highlights.length - 1" class="size-1.5 rounded-full bg-pink-400" aria-hidden="true" />
                    </li>
                </ul>
            </div>

            <!-- Slide caption + interactive pictures -->
            <div
                v-if="count"
                class="rounded-3xl bg-ink-950/55 p-5 ring-1 ring-white/10 backdrop-blur-md sm:p-6 lg:col-span-5"
                role="region"
                aria-roledescription="carousel"
                :aria-label="t('Highlights')"
                @keydown="onKeydown"
                @focusin="focusWithin = true"
                @focusout="focusWithin = false"
            >
                <div class="flex items-center justify-between gap-4">
                    <p class="font-display text-sm font-semibold tracking-[0.2em] text-pink-400">
                        {{ pad(active + 1) }} <span class="text-white/60">/ {{ pad(count) }}</span>
                    </p>
                    <div v-if="count > 1" class="flex items-center gap-2">
                        <button type="button" :class="controlClass" :aria-label="t('Previous slide')" @click="prev">
                            <Icon name="chevron-right" class="size-5 rotate-180" />
                        </button>
                        <button
                            type="button"
                            :class="controlClass"
                            :aria-label="userPaused ? t('Play slideshow') : t('Pause slideshow')"
                            :aria-pressed="userPaused ? 'true' : 'false'"
                            @click="userPaused = !userPaused"
                        >
                            <Icon :name="userPaused ? 'play' : 'pause'" class="size-5" />
                        </button>
                        <button type="button" :class="controlClass" :aria-label="t('Next slide')" @click="next">
                            <Icon name="chevron-right" class="size-5" />
                        </button>
                    </div>
                </div>

                <div class="mt-3 min-h-[7.25rem]" :aria-live="playing ? 'off' : 'polite'">
                    <p class="flex items-center gap-2 text-2xl font-bold text-white">
                        <Icon :name="current.icon" class="size-6 shrink-0 text-pink-400" />
                        {{ current.title }}
                    </p>
                    <p v-if="current.subtitle" class="mt-1 line-clamp-2 text-ink-100">{{ current.subtitle }}</p>
                    <Link
                        v-if="current.href"
                        :href="current.href"
                        class="mt-3 inline-flex items-center gap-1.5 font-semibold text-white underline decoration-pink-400 decoration-2 underline-offset-4 hover:text-pink-200"
                    >
                        {{ current.cta_label || t('Explore :name', { name: current.title }) }}
                        <Icon name="arrow-right" class="size-4" />
                    </Link>
                </div>

                <ul class="mt-5 grid grid-cols-5 gap-2 sm:gap-3">
                    <li v-for="(slide, i) in slides" :key="slide.key">
                        <button
                            type="button"
                            :title="slide.title"
                            :aria-current="i === active ? 'true' : undefined"
                            :aria-label="t('Show slide :n of :total: :title', { n: i + 1, total: count, title: slide.title })"
                            :class="[
                                'group relative block aspect-[4/3] w-full overflow-hidden rounded-xl ring-2 transition duration-300',
                                i === active ? 'ring-pink-400' : 'opacity-60 ring-white/15 hover:opacity-100 hover:ring-white/50',
                            ]"
                            @click="go(i)"
                        >
                            <img
                                :src="slide.image"
                                :srcset="slide.image_srcset || undefined"
                                sizes="120px"
                                alt=""
                                loading="lazy"
                                class="h-full w-full object-cover transition duration-500 group-hover:scale-110"
                            />
                            <span v-if="i === active" class="absolute inset-x-0 bottom-0 h-1 bg-white/25">
                                <span
                                    :key="active"
                                    :class="['block h-full bg-pink-400', playing ? 'animate-[hero-progress_6.5s_linear_forwards]' : 'w-full']"
                                />
                            </span>
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </section>
</template>
