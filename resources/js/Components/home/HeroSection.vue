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
    <section class="relative isolate overflow-hidden bg-navy-950" aria-labelledby="hero-heading">
        <!-- Background: uploaded hero banner, otherwise an abstract stage-light composition -->
        <div class="absolute inset-0 -z-10" aria-hidden="true">
            <picture v-if="heroImage">
                <source v-if="heroImageMobile" media="(max-width: 767px)" :srcset="heroImageMobile" />
                <img :src="heroImage" :srcset="heroImageSrcset || undefined" sizes="100vw" alt="" class="h-full w-full object-cover opacity-35" fetchpriority="high" />
            </picture>
            <svg v-else class="h-full w-full" viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice">
                <defs>
                    <radialGradient id="hero-glow" cx="78%" cy="18%" r="55%">
                        <stop offset="0" stop-color="#D5B66C" stop-opacity="0.22" />
                        <stop offset="1" stop-color="#0B1628" stop-opacity="0" />
                    </radialGradient>
                    <linearGradient id="hero-beam" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0" stop-color="#D5B66C" stop-opacity="0.18" />
                        <stop offset="1" stop-color="#D5B66C" stop-opacity="0" />
                    </linearGradient>
                </defs>
                <rect width="1440" height="900" fill="url(#hero-glow)" />
                <path d="M1130 0 L880 900 L1000 900 Z" fill="url(#hero-beam)" />
                <path d="M1210 0 L1180 900 L1320 900 Z" fill="url(#hero-beam)" opacity="0.7" />
                <path d="M1290 0 L1440 760 L1440 900 L1400 900 Z" fill="url(#hero-beam)" opacity="0.5" />
                <g stroke="#ffffff" stroke-opacity="0.05">
                    <path v-for="i in 12" :key="i" :d="`M0 ${i * 75} H1440`" />
                </g>
            </svg>
            <div class="absolute inset-0 bg-gradient-to-r from-navy-950 via-navy-950/85 to-navy-950/30" />
        </div>

        <div class="container-site grid items-center gap-14 py-20 sm:py-24 lg:grid-cols-12 lg:gap-10 lg:py-28">
            <div class="lg:col-span-7">
                <p v-if="content.eyebrow" class="eyebrow text-gold-400">{{ content.eyebrow }}</p>
                <h1
                    id="hero-heading"
                    class="mt-6 text-[2.6rem] leading-[1.05] font-extrabold text-white sm:text-6xl lg:text-[4.25rem]"
                >
                    <span
                        v-for="(line, i) in lines"
                        :key="i"
                        :class="['block', i === lines.length - 1 ? 'text-gold-400' : '']"
                        >{{ line }}</span
                    >
                </h1>
                <p v-if="section.subtitle" class="mt-8 max-w-xl text-xl font-medium text-white sm:text-2xl">
                    {{ section.subtitle }}
                </p>
                <p v-if="section.body" class="mt-4 max-w-xl text-lg leading-relaxed text-navy-200">{{ section.body }}</p>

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
                        <span v-if="i < content.highlights.length - 1" class="size-1.5 rounded-full bg-gold-400" aria-hidden="true" />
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
                        <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-navy-950/90 to-transparent p-5">
                            <span class="flex items-center gap-2 font-display font-semibold text-white">
                                <Icon :name="tile.icon" class="size-5 text-gold-400" />
                                {{ tile.name }}
                            </span>
                        </div>
                    </MediaImage>
                </div>
            </div>
        </div>
    </section>
</template>
