<script setup>
import AppButton from '../ui/AppButton.vue';
import Icon from '../ui/Icon.vue';
import SectionHeading from '../ui/SectionHeading.vue';

defineProps({ section: { type: Object, required: true } });
</script>

<template>
    <section class="bg-mist py-20 sm:py-28">
        <div class="container-site grid gap-14 lg:grid-cols-12 lg:items-center">
            <div class="lg:col-span-5" v-reveal>
                <SectionHeading :eyebrow="section.subtitle" :title="section.title" :intro="section.body" />
                <AppButton v-if="section.content?.cta" :href="section.content.cta.href" variant="dark" icon="arrow-right" class="mt-10">
                    {{ section.content.cta.label }}
                </AppButton>
            </div>
            <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:col-span-7">
                <li
                    v-for="(category, i) in section.content?.categories ?? []"
                    :key="category.title"
                    v-reveal="i * 70"
                    class="flex flex-col items-start rounded-2xl bg-white p-6 ring-1 ring-navy-900/5"
                >
                    <span class="flex size-12 items-center justify-center rounded-xl bg-navy-900 text-gold-400">
                        <Icon :name="category.icon" class="size-6" />
                    </span>
                    <h3 class="mt-5 text-lg font-semibold text-navy-900">{{ category.title }}</h3>
                </li>
            </ul>
        </div>
    </section>
</template>
