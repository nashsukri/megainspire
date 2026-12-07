<script setup>
import { computed } from 'vue';
import AppButton from '../ui/AppButton.vue';
import Icon from '../ui/Icon.vue';
import MediaImage from '../ui/MediaImage.vue';

const props = defineProps({
    section: { type: Object, required: true },
    divisions: { type: Array, default: () => [] },
    heroImage: { type: String, default: null },
    heroImageSrcset: { type: String, default: null },
    heroImageMobile: { type: String, default: null },
});

const content = computed(() => props.section.content ?? {});
const lines = computed(() => content.value.headline_lines?.length ? content.value.headline_lines : [props.section.title]);
const tiles = computed(() => props.divisions.slice(0, 3));
</script>

<template>
    <section class="relative isolate overflow-hidden bg-ink-950" aria-labelledby="hero-heading">
        <!-- Background: uploaded hero banner, otherwise an abstract stage-light composition -->
        <div class="absolute inset-0 -z-10" aria-hidden="true">
            <picture v-if="heroImage">
                <source v-if="heroImageMobile" media="(max-width: 767px)" :srcset="heroImageMobile" />
                <img :src="heroImage" :srcset="heroImageSrcset || undefined" sizes="100vw" alt="" class="h-full w-full object-cover opacity-35" fetchpriority="high" />
            </picture>
            <svg v-else class="h-full w-full" viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice">
                <defs>
                    <linearGradient id="hero-base" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0" stop-color="#000000" />
                        <stop offset="1" stop-color="#1c1c20" />
                    </linearGradient>
                    <linearGradient id="hero-layer" x1="0" y1="0" x2="1" y2="0">
                        <stop offset="0" stop-color="#FFFFFF" stop-opacity="0" />
                        <stop offset="1" stop-color="#FFFFFF" stop-opacity="0.09" />
                    </linearGradient>
                    <linearGradient id="hero-pink" x1="0" y1="1" x2="1" y2="0">
                        <stop offset="0" stop-color="#FF2B83" />
                        <stop offset="1" stop-color="#E0006F" />
                    </linearGradient>
                </defs>
                <rect width="1440" height="900" fill="url(#hero-base)" />
                <!-- Layer & overlap bands -->
                <path d="M1010 0H1440V900H700z" fill="url(#hero-layer)" />
                <path d="M1180 0H1440V900H900z" fill="url(#hero-layer)" />
                <!-- Main stripe: black + Mega Pink -->
                <path d="M1250 0H1330L1040 900H960z" fill="#000000" fill-opacity="0.65" />
                <path d="M1360 0H1440V120L1130 900H1050z" fill="url(#hero-pink)" />
                <path d="M1440 420V900H1290z" fill="#FF2B83" fill-opacity="0.9" />
            </svg>
            <div class="absolute inset-0 bg-gradient-to-r from-ink-950 via-ink-950/80 to-ink-950/5" />
        </div>

        <div class="container-site grid items-center gap-14 py-20 sm:py-24 lg:grid-cols-12 lg:gap-10 lg:py-28">
            <div class="lg:col-span-7">
                <p v-if="content.eyebrow" class="eyebrow text-pink-400">{{ content.eyebrow }}</p>
                <h1
                    id="hero-heading"
                    class="mt-6 text-[2.6rem] leading-[1.05] font-extrabold text-white sm:text-6xl lg:text-[4.25rem]"
                >
                    <span
                        v-for="(line, i) in lines"
                        :key="i"
                        :class="['block', i === lines.length - 1 ? 'text-pink-400' : '']"
                        >{{ line }}</span
                    >
                </h1>
                <p v-if="section.subtitle" class="mt-8 max-w-xl text-xl font-medium text-white sm:text-2xl">
                    {{ section.subtitle }}
                </p>
                <p v-if="section.body" class="mt-4 max-w-xl text-lg leading-relaxed text-ink-200">{{ section.body }}</p>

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
                    class="mt-12 flex flex-wrap items-center gap-x-6 gap-y-3 border-t border-white/10 pt-8 font-display text-sm font-semibold tracking-[0.2em] text-white uppercase"
                >
                    <li v-for="(item, i) in content.highlights" :key="item" class="flex items-center gap-6">
                        <span>{{ item }}</span>
                        <span v-if="i < content.highlights.length - 1" class="size-1.5 rounded-full bg-pink-400" aria-hidden="true" />
                    </li>
                </ul>
            </div>

            <!-- Pillar collage: shows division photography once uploaded -->
            <div v-if="tiles.length === 3" class="hidden lg:col-span-5 lg:block" aria-hidden="true">
                <div class="grid h-[30rem] grid-cols-2 grid-rows-2 gap-4">
                    <MediaImage
                        v-for="(tile, i) in tiles"
                        :key="tile.slug"
                        :src="tile.image"
                        :srcset="tile.image_srcset"
                        sizes="20vw"
                        :icon="tile.icon"
                        eager
                        :class="['rounded-2xl ring-1 ring-white/10', i === 0 ? 'row-span-2' : '']"
                    >
                        <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-ink-950/90 to-transparent p-5">
                            <span class="flex items-center gap-2 font-display font-semibold text-white">
                                <Icon :name="tile.icon" class="size-5 text-pink-400" />
                                {{ tile.name }}
                            </span>
                        </div>
                    </MediaImage>
                </div>
            </div>
        </div>
    </section>
</template>
