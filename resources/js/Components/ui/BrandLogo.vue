<script setup>
/**
 * Interim text logo for MEGA INSPIRE. Replace with the official logo file
 * (InspireONE → Settings → Branding) once supplied.
 */
defineProps({
    theme: { type: String, default: 'dark' }, // dark = on navy background, light = on white
    compact: { type: Boolean, default: false },
});
</script>

<template>
    <span class="inline-flex items-center gap-3" aria-label="Mega Inspire">
        <svg viewBox="0 0 40 40" class="size-10 shrink-0" aria-hidden="true">
            <rect width="40" height="40" rx="10" :fill="theme === 'dark' ? '#D5B66C' : '#14243D'" />
            <path
                d="M10 28V12.5l10 9 10-9V28"
                fill="none"
                :stroke="theme === 'dark' ? '#0B1628' : '#D5B66C'"
                stroke-width="3"
                stroke-linecap="round"
                stroke-linejoin="round"
            />
            <circle cx="20" cy="29" r="2.2" :fill="theme === 'dark' ? '#0B1628' : '#D5B66C'" />
        </svg>
        <span v-if="!compact" class="flex flex-col leading-none" aria-hidden="true">
            <span
                :class="[
                    'font-display text-[1.05rem] font-extrabold tracking-[0.18em]',
                    theme === 'dark' ? 'text-white' : 'text-navy-900',
                ]"
                >MEGA <span :class="theme === 'dark' ? 'text-gold-400' : 'text-gold-700'">INSPIRE</span></span
            >
            <span
                :class="[
                    'mt-1.5 hidden text-[0.6rem] font-medium tracking-[0.28em] uppercase min-[400px]:block',
                    theme === 'dark' ? 'text-navy-200' : 'text-slate-text',
                ]"
                >Events · Entertainment · Education</span
            >
        </span>
    </span>
</template>
