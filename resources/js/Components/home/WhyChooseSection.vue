<script setup>
import Icon from '../ui/Icon.vue';
import SectionHeading from '../ui/SectionHeading.vue';

defineProps({ section: { type: Object, required: true } });

const icons = ['layers', 'target', 'users', 'sparkles', 'device', 'wallet', 'shield'];
</script>

<template>
    <section class="py-20 sm:py-28">
        <div class="container-site grid gap-14 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <div class="lg:sticky lg:top-36" v-reveal>
                    <SectionHeading :eyebrow="section.subtitle" :title="section.title" :intro="section.body" />
                </div>
            </div>
            <ul class="grid gap-x-10 gap-y-10 sm:grid-cols-2 lg:col-span-8">
                <li v-for="(item, i) in section.content?.items ?? []" :key="item.title" v-reveal="(i % 2) * 90" class="flex gap-5">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-gold-100 text-gold-800">
                        <Icon :name="icons[i % icons.length]" class="size-6" />
                    </span>
                    <div>
                        <h3 class="text-lg font-bold text-navy-900">{{ item.title }}</h3>
                        <p class="mt-1.5 leading-relaxed text-slate-text">{{ item.text }}</p>
                    </div>
                </li>
            </ul>
        </div>
    </section>
</template>
