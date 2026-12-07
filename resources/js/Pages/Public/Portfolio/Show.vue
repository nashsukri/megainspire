<script setup>
import Link from '@/Components/ui/LocaleLink.vue';
import ProjectCard from '@/Components/cards/ProjectCard.vue';
import CtaBand from '@/Components/layout/CtaBand.vue';
import PageHeader from '@/Components/layout/PageHeader.vue';
import Icon from '@/Components/ui/Icon.vue';
import MediaImage from '@/Components/ui/MediaImage.vue';
import { useTrans } from '@/composables/useTrans';
import PublicLayout from '@/Layouts/PublicLayout.vue';

defineProps({
    project: { type: Object, required: true },
    related: { type: Array, default: () => [] },
});

const { t } = useTrans();
</script>

<template>
    <PublicLayout>
        <PageHeader
            :eyebrow="project.category || project.division"
            :title="project.title"
            :intro="project.summary"
            :breadcrumbs="[{ label: t('Our Portfolio'), href: '/portfolio' }, { label: project.title }]"
        />

        <section class="container-site grid gap-12 py-14 sm:py-20 lg:grid-cols-12">
            <article class="lg:col-span-8">
                <MediaImage :src="project.image" :srcset="project.image_srcset" :alt="project.title" eager class="aspect-[16/9] rounded-3xl" sizes="(min-width: 1024px) 66vw, 100vw" />
                <!-- Staff-authored HTML, sanitised server-side (RichText). -->
                <div v-if="project.description" class="prose-brand mt-10 max-w-none" v-html="project.description" />

                <section v-if="project.gallery.length" class="mt-14" :aria-label="t('Gallery')">
                    <h2 class="text-2xl font-bold text-navy-900">{{ t('Gallery') }}</h2>
                    <ul class="mt-6 grid gap-4 sm:grid-cols-2">
                        <li v-for="(image, i) in project.gallery" :key="i">
                            <figure>
                                <MediaImage :src="image.src" :srcset="image.srcset" :alt="image.alt" class="aspect-[4/3] rounded-2xl" sizes="(min-width: 640px) 33vw, 100vw" />
                                <figcaption v-if="image.caption" class="mt-2 text-sm text-slate-text">{{ image.caption }}</figcaption>
                            </figure>
                        </li>
                    </ul>
                </section>
            </article>

            <aside class="lg:col-span-4">
                <dl class="space-y-6 rounded-3xl bg-mist p-8 lg:sticky lg:top-36">
                    <div v-if="project.client">
                        <dt class="text-sm font-semibold tracking-wide text-slate-text uppercase">{{ t('Client') }}</dt>
                        <dd class="mt-1 font-semibold text-navy-900">{{ project.client }}</dd>
                    </div>
                    <div v-if="project.division">
                        <dt class="text-sm font-semibold tracking-wide text-slate-text uppercase">{{ t('Division') }}</dt>
                        <dd class="mt-1">
                            <Link v-if="project.division_href" :href="project.division_href" class="font-semibold text-navy-900 underline">{{ project.division }}</Link>
                            <span v-else class="font-semibold text-navy-900">{{ project.division }}</span>
                        </dd>
                    </div>
                    <div v-if="project.event_date">
                        <dt class="text-sm font-semibold tracking-wide text-slate-text uppercase">{{ t('Date') }}</dt>
                        <dd class="mt-1 flex items-center gap-2 font-semibold text-navy-900"><Icon name="calendar" class="size-4 text-gold-700" />{{ project.event_date }}</dd>
                    </div>
                    <div v-if="project.location">
                        <dt class="text-sm font-semibold tracking-wide text-slate-text uppercase">{{ t('Location') }}</dt>
                        <dd class="mt-1 flex items-center gap-2 font-semibold text-navy-900"><Icon name="map-pin" class="size-4 text-gold-700" />{{ project.location }}</dd>
                    </div>
                    <div v-if="project.services.length">
                        <dt class="text-sm font-semibold tracking-wide text-slate-text uppercase">{{ t('Services provided') }}</dt>
                        <dd class="mt-3">
                            <ul class="flex flex-wrap gap-2">
                                <li v-for="service in project.services" :key="service" class="rounded-full bg-white px-3 py-1 text-sm font-medium text-navy-900">{{ service }}</li>
                            </ul>
                        </dd>
                    </div>
                </dl>
            </aside>
        </section>

        <section v-if="related.length" class="bg-mist py-16 sm:py-20">
            <div class="container-site">
                <h2 class="text-3xl font-bold text-navy-900">{{ t('More projects') }}</h2>
                <ul class="mt-10 grid gap-8 md:grid-cols-2 lg:grid-cols-3">
                    <li v-for="item in related" :key="item.slug"><ProjectCard :project="item" /></li>
                </ul>
            </div>
        </section>

        <CtaBand />
    </PublicLayout>
</template>
