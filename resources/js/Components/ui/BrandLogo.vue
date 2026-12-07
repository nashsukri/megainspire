<script setup>
/**
 * Shows the logo uploaded in InspireONE → Settings → Branding; until then the guideline's horizontal
 * lock-up: Mi mark | MEGA / INSPIRE, with the pillars line underneath.
 */
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import BrandMark from './BrandMark.vue';

const page = usePage();
const props = defineProps({
    theme: { type: String, default: 'dark' }, // dark = on black background, light = on white
    compact: { type: Boolean, default: false },
    pillars: { type: Boolean, default: true }, // the 'Education · Entertainment · Events' line
    size: { type: String, default: 'md' }, // md (header) | lg (footer; keeps the original's text proportions)
});
// "dark" theme sits on black backgrounds, so it uses the logo made for dark backgrounds.
const uploaded = computed(() => {
    const branding = page.props.branding ?? {};
    return props.theme === 'dark' ? branding.logo_dark ?? branding.logo : branding.logo ?? branding.logo_dark;
});
</script>

<template>
    <img v-if="uploaded && !compact" :src="uploaded" alt="Mega Inspire" class="h-11 w-auto" />
    <span v-else class="inline-flex items-center gap-3" role="img" aria-label="Mega Inspire">
        <BrandMark :tone="theme === 'dark' ? 'dark' : 'light'" :class="[size === 'lg' ? 'size-16' : 'size-11', 'shrink-0']" />
        <!-- Original lettering: letter-spaced MEGA INSPIRE on one line (Montserrat SemiBold). -->
        <span v-if="!compact" class="inline-flex flex-col leading-none" aria-hidden="true">
            <span :class="[size === 'lg' ? 'text-[1.45rem]' : 'text-[1.05rem]', 'font-display font-semibold tracking-[0.1em] whitespace-nowrap']">
                <span :class="theme === 'dark' ? 'text-white' : 'text-ink-950'">MEGA</span>
                <span class="ml-[0.4em] text-pink-400">INSPIRE</span>
            </span>
            <span
                v-if="pillars"
                :class="[
                    'mt-2 hidden items-center justify-between gap-1.5 px-[3%] tracking-[0.02em] whitespace-nowrap min-[400px]:flex',
                    size === 'lg' ? 'text-[0.56rem]' : 'text-[0.5rem]',
                    theme === 'dark' ? 'text-ink-200' : 'text-slate-text',
                ]"
            >
                Education<span class="size-[3px] rounded-full bg-pink-400" />Entertainment<span class="size-[3px] rounded-full bg-pink-400" />Events
            </span>
        </span>
    </span>
</template>
