<script setup>
import SectionHeading from '../ui/SectionHeading.vue';

defineProps({ section: { type: Object, required: true } });
</script>

<template>
    <section class="py-20 sm:py-28">
        <div class="container-site">
            <SectionHeading :eyebrow="section.subtitle" :title="section.title" :intro="section.body" align="center" v-reveal />
            <ol class="relative mt-16 grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                <li v-for="(step, i) in section.content?.steps ?? []" :key="step.title" v-reveal="(i % 3) * 90" class="relative flex gap-5">
                    <span
                        class="flex size-14 shrink-0 items-center justify-center rounded-full border-2 border-gold-400 font-display text-lg font-bold text-navy-900"
                        aria-hidden="true"
                    >
                        {{ i + 1 }}
                    </span>
                    <div class="pt-2">
                        <h3 class="text-xl font-bold text-navy-900">
                            <span class="sr-only">Step {{ i + 1 }}: </span>{{ step.title }}
                        </h3>
                        <p class="mt-2 leading-relaxed text-slate-text">{{ step.text }}</p>
                    </div>
                </li>
            </ol>
        </div>
    </section>
</template>
