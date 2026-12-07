<script setup>
import ProjectCard from '../cards/ProjectCard.vue';
import AppButton from '../ui/AppButton.vue';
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
                    <ProjectCard :project="project" />
                </li>
            </ul>
        </div>
    </section>
</template>
