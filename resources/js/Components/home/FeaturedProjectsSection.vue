<script setup>
import { Link } from '@inertiajs/vue3';
import AppButton from '../ui/AppButton.vue';
import Icon from '../ui/Icon.vue';
import MediaImage from '../ui/MediaImage.vue';
import SectionHeading from '../ui/SectionHeading.vue';

defineProps({
    section: { type: Object, required: true },
    projects: { type: Array, default: () => [] },
});
</script>

<template>
    <!-- Rendered only when published projects with content exist (see PortfolioProject::scopeDisplayable). -->
    <section v-if="projects.length" class="bg-mist py-20 sm:py-28">
        <div class="container-site">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between" v-reveal>
                <SectionHeading :eyebrow="section.subtitle" :title="section.title" :intro="section.body" />
                <AppButton v-if="section.content?.cta" :href="section.content.cta.href" variant="outline" icon="arrow-right" class="shrink-0">
                    {{ section.content.cta.label }}
                </AppButton>
            </div>

            <ul class="mt-14 grid gap-8 md:grid-cols-2 lg:grid-cols-3">
                <li v-for="(project, i) in projects" :key="project.slug" v-reveal="i * 100">
                    <article class="group relative flex h-full flex-col overflow-hidden rounded-3xl bg-white ring-1 ring-navy-900/5">
                        <MediaImage :src="project.image" :alt="project.title" class="aspect-[4/3]" img-class="transition duration-500 group-hover:scale-105">
                            <span
                                v-if="project.category"
                                class="absolute top-4 left-4 rounded-full bg-white/95 px-3 py-1 text-xs font-semibold text-navy-900"
                            >
                                {{ project.category }}
                            </span>
                        </MediaImage>
                        <div class="flex flex-1 flex-col p-7">
                            <p class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-text">
                                <span v-if="project.event_date" class="inline-flex items-center gap-1.5">
                                    <Icon name="calendar" class="size-4 text-gold-700" /> {{ project.event_date }}
                                </span>
                                <span v-if="project.location" class="inline-flex items-center gap-1.5">
                                    <Icon name="map-pin" class="size-4 text-gold-700" /> {{ project.location }}
                                </span>
                            </p>
                            <h3 class="mt-3 text-xl font-bold text-navy-900">
                                <Link :href="project.href" class="after:absolute after:inset-0 focus:outline-none">{{ project.title }}</Link>
                            </h3>
                            <p class="mt-3 line-clamp-3 leading-relaxed text-slate-text">{{ project.summary }}</p>
                            <ul v-if="project.services.length" class="mt-auto flex flex-wrap gap-2 pt-6">
                                <li
                                    v-for="service in project.services.slice(0, 3)"
                                    :key="service"
                                    class="rounded-full bg-mist px-3 py-1 text-xs font-medium text-navy-900"
                                >
                                    {{ service }}
                                </li>
                            </ul>
                        </div>
                    </article>
                </li>
            </ul>
        </div>
    </section>
</template>
