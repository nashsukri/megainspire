<script setup>
import Link from '@/Components/ui/LocaleLink.vue';
import { computed } from 'vue';
import CtaBand from '@/Components/layout/CtaBand.vue';
import PageHeader from '@/Components/layout/PageHeader.vue';
import Icon from '@/Components/ui/Icon.vue';
import MediaImage from '@/Components/ui/MediaImage.vue';
import { useTrans } from '@/composables/useTrans';
import PublicLayout from '@/Layouts/PublicLayout.vue';

const props = defineProps({ divisions: { type: Array, required: true } });
const { t } = useTrans();

const core = computed(() => props.divisions.filter((d) => d.type === 'core'));
const supporting = computed(() => props.divisions.filter((d) => d.type !== 'core'));
</script>

<template>
    <PublicLayout>
        <PageHeader
            :eyebrow="t('Our Solutions')"
            :title="t('Integrated solutions for Events, Entertainment & Education')"
            :intro="t('Three focused divisions supported by Digital Event Solutions — coordinated by one accountable team.')"
            :breadcrumbs="[{ label: t('Our Solutions') }]"
        />

        <section class="container-site py-16 sm:py-24">
            <ul class="space-y-8">
                <li v-for="(division, i) in core" :key="division.slug" v-reveal>
                    <article class="grid overflow-hidden rounded-3xl ring-1 ring-navy-900/10 lg:grid-cols-12">
                        <MediaImage
                            :src="division.image"
                            :srcset="division.image_srcset"
                            sizes="(min-width: 1024px) 42vw, 100vw"
                            :alt="division.name"
                            :icon="division.icon"
                            :class="['min-h-64 lg:col-span-5', i % 2 ? 'lg:order-last' : '']"
                        />
                        <div class="p-8 sm:p-12 lg:col-span-7">
                            <span class="flex size-12 items-center justify-center rounded-xl bg-gold-400 text-navy-950">
                                <Icon :name="division.icon" class="size-6" />
                            </span>
                            <h2 class="mt-6 text-3xl font-bold text-navy-900">{{ division.name }}</h2>
                            <p class="mt-2 font-medium text-gold-800">{{ division.tagline }}</p>
                            <p class="mt-4 leading-relaxed text-slate-text">{{ division.summary }}</p>
                            <ul class="mt-6 grid gap-x-6 gap-y-2 text-sm text-navy-900 sm:grid-cols-2">
                                <li v-for="service in division.services" :key="service.slug" class="flex items-start gap-2">
                                    <Icon name="check" class="mt-0.5 size-4 shrink-0 text-gold-700" /> {{ service.name }}
                                </li>
                            </ul>
                            <Link :href="division.href" class="mt-8 inline-flex items-center gap-2 font-semibold text-navy-900 hover:text-gold-700">
                                {{ t('Explore :name', { name: division.name }) }} <Icon name="arrow-right" class="size-4" />
                            </Link>
                        </div>
                    </article>
                </li>
            </ul>

            <div v-for="division in supporting" :key="division.slug" class="mt-16 rounded-3xl bg-navy-900 p-8 text-white sm:p-12" v-reveal>
                <p class="eyebrow text-gold-400">{{ t('Supporting all divisions') }}</p>
                <h2 class="mt-4 text-3xl font-bold">{{ division.name }}</h2>
                <p class="mt-4 max-w-3xl leading-relaxed text-navy-200">{{ division.summary }}</p>
                <ul class="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <li v-for="service in division.services" :key="service.slug" class="flex items-center gap-3 rounded-xl bg-white/5 px-4 py-3">
                        <Icon name="check-circle" class="size-5 shrink-0 text-gold-400" /> {{ service.name }}
                    </li>
                </ul>
                <Link :href="division.href" class="mt-8 inline-flex items-center gap-2 font-semibold text-gold-400 hover:text-gold-300">
                    {{ t('Explore :name', { name: division.name }) }} <Icon name="arrow-right" class="size-4" />
                </Link>
            </div>
        </section>
        <CtaBand />
    </PublicLayout>
</template>
