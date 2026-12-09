<script setup>
import { computed } from 'vue';
import MediaCard from '@/Components/cards/MediaCard.vue';
import CtaBand from '@/Components/layout/CtaBand.vue';
import PageHeader from '@/Components/layout/PageHeader.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import FilterChips from '@/Components/ui/FilterChips.vue';
import Icon from '@/Components/ui/Icon.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import { useTrans } from '@/composables/useTrans';
import { mediaTypePlural } from '@/lib/mediaTypes';
import PublicLayout from '@/Layouts/PublicLayout.vue';

const props = defineProps({
    posts: { type: Object, required: true },
    filters: { type: Object, required: true },
});

const { t } = useTrans();

const chips = computed(() => [
    { label: t('All'), href: '/media-centre', active: !props.filters.active },
    ...props.filters.types.map((type) => ({ label: t(mediaTypePlural(type)), href: `/media-centre?type=${type}`, active: props.filters.active === type })),
]);
</script>

<template>
    <PublicLayout>
        <PageHeader
            :eyebrow="t('Media Centre')"
            :title="t('News and stories from Mega Inspire')"
            :intro="t('Announcements, articles and highlights from our work across events, entertainment and education.')"
            :breadcrumbs="[{ label: t('Media Centre') }]"
        />

        <section class="bg-mist py-14 sm:py-20">
            <div class="container-site">
                <FilterChips v-if="filters.types.length > 1" :label="t('Filter by type')" :options="chips" class="mb-10" />

                <ul v-if="posts.data.length" class="grid gap-8 md:grid-cols-2 lg:grid-cols-3">
                    <li v-for="post in posts.data" :key="post.slug">
                        <MediaCard :post="post" heading-level="h2" />
                    </li>
                </ul>

                <!-- Honest empty state: nothing is invented while the first posts are prepared. -->
                <div v-else class="mx-auto max-w-2xl rounded-3xl bg-white p-10 text-center ring-1 ring-ink-900/5 sm:p-14">
                    <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-ink-900 text-pink-400">
                        <Icon name="newspaper" class="size-7" />
                    </span>
                    <h2 class="mt-6 text-2xl font-bold text-ink-900">{{ t('No news yet') }}</h2>
                    <p class="mt-3 text-slate-text">{{ t('Our latest news and announcements will appear here. In the meantime, see what is coming up.') }}</p>
                    <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                        <AppButton href="/events" icon="arrow-right">{{ t('Upcoming Events') }}</AppButton>
                        <AppButton href="/contact-us" variant="outline">{{ t('Contact Us') }}</AppButton>
                    </div>
                </div>

                <Pagination :paginator="posts" />
            </div>
        </section>

        <CtaBand />
    </PublicLayout>
</template>
