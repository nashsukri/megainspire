<script setup>
import { computed } from 'vue';
import AppButton from '../ui/AppButton.vue';
import BrandStripes from '../ui/BrandStripes.vue';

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
        <div class="relative mx-auto max-w-7xl overflow-hidden rounded-[2rem] bg-ink-950 px-6 py-16 text-center sm:px-12 sm:py-24" v-reveal>
            <BrandStripes variant="corner" class="pointer-events-none absolute right-0 bottom-0 h-48 w-80 sm:h-64 sm:w-[30rem]" />
            <svg class="pointer-events-none absolute top-0 left-0 h-24 w-48 sm:h-32 sm:w-64" viewBox="0 0 200 100" aria-hidden="true">
                <path d="M0 0h120L40 100H0z" fill="#FFFFFF" fill-opacity="0.05" />
                <path d="M0 0h60L0 75z" fill="#FF2B83" />
            </svg>
            <div class="relative mx-auto max-w-3xl">
                <h2 class="text-3xl leading-tight font-bold text-white sm:text-5xl">{{ section.title }}</h2>
                <p v-if="section.body" class="mx-auto mt-6 max-w-2xl text-lg leading-relaxed text-ink-200">{{ section.body }}</p>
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
