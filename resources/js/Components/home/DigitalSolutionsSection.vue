<script setup>
import AppButton from '../ui/AppButton.vue';
import Icon from '../ui/Icon.vue';
import SectionHeading from '../ui/SectionHeading.vue';

defineProps({ section: { type: Object, required: true } });
</script>

<template>
    <section class="relative overflow-hidden bg-navy-900 py-20 sm:py-28">
        <div class="pointer-events-none absolute -top-40 -right-40 size-[32rem] rounded-full bg-gold-400/10 blur-3xl" aria-hidden="true" />
        <div class="container-site relative grid gap-14 lg:grid-cols-12 lg:items-center">
            <div class="lg:col-span-5" v-reveal>
                <SectionHeading :eyebrow="section.subtitle" :title="section.title" :intro="section.body" theme="dark" />
                <AppButton
                    v-if="section.content?.cta"
                    :href="section.content.cta.href"
                    icon="arrow-right"
                    class="mt-10"
                >
                    {{ section.content.cta.label }}
                </AppButton>
            </div>
            <ul class="grid gap-4 sm:grid-cols-2 lg:col-span-7 lg:grid-cols-3">
                <li
                    v-for="(feature, i) in section.content?.features ?? []"
                    :key="feature.title"
                    v-reveal="i * 70"
                    class="rounded-2xl border border-white/10 bg-white/[0.04] p-6 transition hover:border-gold-400/40 hover:bg-white/[0.07]"
                >
                    <span class="flex size-11 items-center justify-center rounded-xl bg-gold-400/15 text-gold-400">
                        <Icon :name="feature.icon" class="size-6" />
                    </span>
                    <h3 class="mt-5 text-lg font-semibold text-white">{{ feature.title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-navy-200">{{ feature.text }}</p>
                </li>
            </ul>
        </div>
    </section>
</template>
