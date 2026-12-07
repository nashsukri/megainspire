<script setup>
import { computed } from 'vue';
import AppButton from '../ui/AppButton.vue';

const props = defineProps({
    section: { type: Object, required: true },
    consultationUrl: { type: String, default: null },
});

// "Book a Consultation" links to the BCL.my booking page when configured in InspireONE → Settings → BCL.
const ctas = computed(() =>
    (props.section.content?.ctas ?? []).map((cta) =>
        cta.bcl_setting === 'consultation_url' && props.consultationUrl ? { ...cta, href: props.consultationUrl } : cta,
    ),
);
</script>

<template>
    <section class="px-5 pb-20 sm:px-8 sm:pb-28 lg:px-10">
        <div class="relative mx-auto max-w-7xl overflow-hidden rounded-[2rem] bg-navy-950 px-6 py-16 text-center sm:px-12 sm:py-24" v-reveal>
            <svg class="pointer-events-none absolute inset-0 h-full w-full opacity-40" aria-hidden="true" preserveAspectRatio="none" viewBox="0 0 800 400">
                <path d="M0 400 C 200 260, 600 260, 800 400" fill="none" stroke="#D5B66C" stroke-opacity="0.35" />
                <path d="M0 360 C 220 210, 580 210, 800 360" fill="none" stroke="#D5B66C" stroke-opacity="0.2" />
                <path d="M0 0 C 200 140, 600 140, 800 0" fill="none" stroke="#ffffff" stroke-opacity="0.08" />
            </svg>
            <div class="relative mx-auto max-w-3xl">
                <h2 class="text-3xl leading-tight font-bold text-white sm:text-5xl">{{ section.title }}</h2>
                <p v-if="section.body" class="mx-auto mt-6 max-w-2xl text-lg leading-relaxed text-navy-200">{{ section.body }}</p>
                <div class="mt-10 flex flex-col justify-center gap-4 sm:flex-row sm:items-center">
                    <AppButton
                        v-for="(cta, i) in ctas"
                        :key="cta.label"
                        :href="cta.href"
                        :variant="cta.variant || 'primary'"
                        size="lg"
                        :icon="i === 0 ? 'arrow-right' : null"
                        :class="cta.variant?.startsWith('ghost') ? 'sm:px-4' : ''"
                    >
                        {{ cta.label }}
                    </AppButton>
                </div>
            </div>
        </div>
    </section>
</template>
