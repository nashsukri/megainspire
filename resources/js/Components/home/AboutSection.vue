<script setup>
import AppButton from '../ui/AppButton.vue';
import SectionHeading from '../ui/SectionHeading.vue';

defineProps({ section: { type: Object, required: true } });
</script>

<template>
    <section class="py-20 sm:py-28">
        <div class="container-site grid gap-14 lg:grid-cols-12 lg:gap-16">
            <div class="lg:col-span-5" v-reveal>
                <SectionHeading :eyebrow="section.subtitle" :title="section.title" />
                <p v-if="section.body" class="mt-6 text-lg leading-relaxed text-slate-text">{{ section.body }}</p>
                <AppButton
                    v-if="section.content?.cta"
                    :href="section.content.cta.href"
                    variant="ghost"
                    icon="arrow-right"
                    class="mt-8"
                >
                    {{ section.content.cta.label }}
                </AppButton>
            </div>

            <ol class="grid gap-5 sm:grid-cols-2 lg:col-span-7">
                <li
                    v-for="(step, i) in section.content?.steps ?? []"
                    :key="step.title"
                    v-reveal="i * 90"
                    :class="[
                        'relative rounded-2xl p-8 transition',
                        i === 3 ? 'bg-navy-900 text-white' : 'bg-mist text-navy-900',
                    ]"
                >
                    <span
                        :class="[
                            'font-display text-sm font-bold tracking-[0.2em]',
                            i === 3 ? 'text-gold-400' : 'text-gold-800',
                        ]"
                        aria-hidden="true"
                        >0{{ i + 1 }}</span
                    >
                    <h3 class="mt-4 text-2xl font-bold">{{ step.title }}</h3>
                    <p :class="['mt-3 leading-relaxed', i === 3 ? 'text-navy-200' : 'text-slate-text']">{{ step.text }}</p>
                </li>
            </ol>
        </div>
    </section>
</template>
