<script setup>
import Link from '@/Components/ui/LocaleLink.vue';
import { useTrans } from '@/composables/useTrans';
import Icon from '../ui/Icon.vue';
import MediaImage from '../ui/MediaImage.vue';
import SectionHeading from '../ui/SectionHeading.vue';

defineProps({
    section: { type: Object, required: true },
    divisions: { type: Array, default: () => [] },
});

const { t } = useTrans();
</script>

<template>
    <section v-if="divisions.length" class="bg-mist py-20 sm:py-28">
        <div class="container-site">
            <SectionHeading v-reveal :eyebrow="section.subtitle" :title="section.title" :intro="section.body" align="center" />

            <ul class="mt-14 grid gap-6 lg:grid-cols-3">
                <li v-for="(division, i) in divisions" :key="division.slug" v-reveal="i * 100">
                    <Link
                        :href="division.href"
                        class="group flex h-full flex-col overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-ink-900/5 transition duration-300 hover:-translate-y-1 hover:shadow-xl"
                    >
                        <div class="relative">
                            <MediaImage
                                :src="division.image"
                                :srcset="division.image_srcset"
                                :alt="division.name"
                                :icon="division.icon"
                                class="aspect-[16/10]"
                            />
                            <span
                                class="absolute bottom-0 left-8 flex size-14 translate-y-1/2 items-center justify-center rounded-2xl bg-pink-400 text-ink-950 shadow-lg"
                                aria-hidden="true"
                            >
                                <Icon :name="division.icon" class="size-7" />
                            </span>
                        </div>
                        <div class="flex flex-1 flex-col p-8 pt-12">
                            <h3 class="text-2xl font-bold text-ink-900">{{ division.name }}</h3>
                            <p class="mt-2 font-medium text-pink-800">{{ division.tagline }}</p>
                            <p class="mt-4 leading-relaxed text-slate-text">{{ division.summary }}</p>
                            <ul class="mt-6 space-y-2 text-sm text-ink-900">
                                <li v-for="service in division.services" :key="service.slug" class="flex items-start gap-2">
                                    <Icon name="check" class="mt-0.5 size-4 shrink-0 text-pink-700" />
                                    {{ service.name }}
                                </li>
                            </ul>
                            <span class="mt-auto inline-flex items-center gap-2 pt-8 font-semibold text-ink-900 transition group-hover:text-pink-700">
                                {{ t('Explore :name', { name: division.name }) }}
                                <Icon name="arrow-right" class="size-4 transition-transform group-hover:translate-x-1" />
                            </span>
                        </div>
                    </Link>
                </li>
            </ul>
        </div>
    </section>
</template>
