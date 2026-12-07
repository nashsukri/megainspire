<script setup>
import { computed } from 'vue';
import ProjectCard from '@/Components/cards/ProjectCard.vue';
import CtaBand from '@/Components/layout/CtaBand.vue';
import PageHeader from '@/Components/layout/PageHeader.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import FilterChips from '@/Components/ui/FilterChips.vue';
import Icon from '@/Components/ui/Icon.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import { useTrans } from '@/composables/useTrans';
import PublicLayout from '@/Layouts/PublicLayout.vue';

const props = defineProps({
    projects: { type: Object, required: true },
    filters: { type: Object, required: true },
});

const { t } = useTrans();

const chips = computed(() => [
    { label: t('All projects'), href: '/portfolio', active: !props.filters.active },
    ...props.filters.divisions.map((d) => ({ label: d.name, href: `/portfolio?division=${d.slug}`, active: props.filters.active === d.slug })),
]);
</script>

<template>
    <PublicLayout>
        <PageHeader
            :eyebrow="t('Our Portfolio')"
            :title="t('Experiences we have helped deliver')"
            :intro="t('A selection of events, entertainment and education programmes coordinated with our partner network.')"
            :breadcrumbs="[{ label: t('Our Portfolio') }]"
        />

        <section class="bg-mist py-14 sm:py-20">
            <div class="container-site">
                <FilterChips v-if="filters.divisions.length > 1" :label="t('Filter by division')" :options="chips" class="mb-10" />

                <ul v-if="projects.data.length" class="grid gap-8 md:grid-cols-2 lg:grid-cols-3">
                    <li v-for="project in projects.data" :key="project.slug">
                        <ProjectCard :project="project" heading-level="h2" />
                    </li>
                </ul>

                <!-- Honest empty state: no projects are invented while the portfolio is being prepared. -->
                <div v-else class="mx-auto max-w-2xl rounded-3xl bg-white p-10 text-center ring-1 ring-navy-900/5 sm:p-14">
                    <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-navy-900 text-gold-400">
                        <Icon name="photo" class="size-7" />
                    </span>
                    <h2 class="mt-6 text-2xl font-bold text-navy-900">{{ t('Our portfolio is being prepared') }}</h2>
                    <p class="mt-3 text-slate-text">{{ t('Project case studies will be published here. Talk to us about what we can coordinate for you.') }}</p>
                    <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                        <AppButton href="/get-a-proposal" icon="arrow-right">{{ t('Get a Proposal') }}</AppButton>
                        <AppButton href="/solutions" variant="outline">{{ t('Explore Our Solutions') }}</AppButton>
                    </div>
                </div>

                <Pagination :paginator="projects" />
            </div>
        </section>

        <CtaBand />
    </PublicLayout>
</template>
