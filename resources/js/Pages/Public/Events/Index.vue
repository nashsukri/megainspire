<script setup>
import { computed } from 'vue';
import EventCard from '@/Components/cards/EventCard.vue';
import CtaBand from '@/Components/layout/CtaBand.vue';
import PageHeader from '@/Components/layout/PageHeader.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import FilterChips from '@/Components/ui/FilterChips.vue';
import Icon from '@/Components/ui/Icon.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import { useTrans } from '@/composables/useTrans';
import PublicLayout from '@/Layouts/PublicLayout.vue';

const props = defineProps({
    events: { type: Object, required: true },
    past: { type: Boolean, default: false },
    hasPast: { type: Boolean, default: false },
});

const { t } = useTrans();
const title = computed(() => (props.past ? t('Past Events') : t('Upcoming Events')));
const tabs = computed(() => [
    { label: t('Upcoming'), href: '/events', active: !props.past },
    { label: t('Past events'), href: '/events/past', active: props.past },
]);
</script>

<template>
    <PublicLayout>
        <PageHeader
            :eyebrow="t('Events')"
            :title="title"
            :intro="past ? t('Events and programmes we have organised or coordinated.') : t('Join our upcoming events, workshops and programmes. Registration, tickets and payment are handled securely on BCL.my.')"
            :breadcrumbs="past ? [{ label: t('Upcoming Events'), href: '/events' }, { label: t('Past Events') }] : [{ label: t('Upcoming Events') }]"
        />

        <section class="py-14 sm:py-20">
            <div class="container-site">
                <FilterChips v-if="hasPast" :label="t('Event listings')" :options="tabs" class="mb-10" />

                <ul v-if="events.data.length" class="space-y-5">
                    <li v-for="event in events.data" :key="event.slug"><EventCard :event="event" :past="past" heading-level="h2" /></li>
                </ul>

                <div v-else class="mx-auto max-w-2xl rounded-3xl bg-mist p-10 text-center sm:p-14">
                    <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-navy-900 text-gold-400">
                        <Icon name="calendar" class="size-7" />
                    </span>
                    <h2 class="mt-6 text-2xl font-bold text-navy-900">{{ past ? t('No past events to show yet') : t('No upcoming events right now') }}</h2>
                    <p class="mt-3 text-slate-text">
                        {{ t('New events are announced here. Planning your own event or programme? We can help you organise it.') }}
                    </p>
                    <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                        <AppButton href="/get-a-proposal" icon="arrow-right">{{ t('Get a Proposal') }}</AppButton>
                        <AppButton href="/contact-us" variant="outline">{{ t('Contact Us') }}</AppButton>
                    </div>
                </div>

                <Pagination :paginator="events" />
            </div>
        </section>

        <CtaBand />
    </PublicLayout>
</template>
