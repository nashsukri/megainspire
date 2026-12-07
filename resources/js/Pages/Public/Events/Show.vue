<script setup>
import Link from '@/Components/ui/LocaleLink.vue';
import EventCard from '@/Components/cards/EventCard.vue';
import CtaBand from '@/Components/layout/CtaBand.vue';
import PageHeader from '@/Components/layout/PageHeader.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import Icon from '@/Components/ui/Icon.vue';
import MediaImage from '@/Components/ui/MediaImage.vue';
import { useTrans } from '@/composables/useTrans';
import PublicLayout from '@/Layouts/PublicLayout.vue';

const props = defineProps({
    event: { type: Object, required: true },
    more: { type: Array, default: () => [] },
});

const { t } = useTrans();
const primary = props.event.bcl_actions[0] ?? null;
const secondary = props.event.bcl_actions.slice(1);
</script>

<template>
    <PublicLayout>
        <PageHeader
            :eyebrow="event.is_past ? t('Past Event') : t('Upcoming Event')"
            :title="event.title"
            :intro="event.summary"
            :breadcrumbs="[{ label: event.is_past ? t('Past Events') : t('Upcoming Events'), href: event.is_past ? '/events/past' : '/events' }, { label: event.title }]"
        />

        <section class="container-site grid gap-12 py-14 sm:py-20 lg:grid-cols-12">
            <article class="lg:col-span-8">
                <MediaImage :src="event.image" :srcset="event.image_srcset" :alt="event.title" eager icon="calendar" class="aspect-[16/9] rounded-3xl" sizes="(min-width: 1024px) 66vw, 100vw" />
                <!-- Staff-authored HTML, sanitised server-side (RichText). -->
                <div v-if="event.description" class="prose-brand mt-10 max-w-none" v-html="event.description" />
            </article>

            <aside class="order-first lg:order-none lg:col-span-4">
                <div class="space-y-6 lg:sticky lg:top-36">
                    <div class="rounded-3xl bg-ink-900 p-8 text-white">
                        <dl class="space-y-5">
                        <div class="flex gap-3">
                            <Icon name="calendar" class="mt-0.5 size-5 shrink-0 text-pink-400" />
                            <div>
                                <dt class="sr-only">{{ t('Date') }}</dt>
                                <dd>
                                    <time :datetime="event.starts_at" class="font-semibold">{{ event.date_label }}<template v-if="event.end_label"> – {{ event.end_label }}</template></time>
                                    <span v-if="event.time_label" class="block text-sm text-ink-200">{{ event.time_label }}</span>
                                </dd>
                            </div>
                        </div>
                        <div v-if="event.venue || event.city" class="flex gap-3">
                            <Icon name="map-pin" class="mt-0.5 size-5 shrink-0 text-pink-400" />
                            <div>
                                <dt class="sr-only">{{ t('Venue') }}</dt>
                                <dd>
                                    <span class="font-semibold">{{ event.venue || event.city }}</span>
                                    <span v-if="event.venue && (event.city || event.state)" class="block text-sm text-ink-200">{{ [event.city, event.state].filter(Boolean).join(', ') }}</span>
                                </dd>
                            </div>
                        </div>
                        <div v-if="event.organiser" class="flex gap-3">
                            <Icon name="users" class="mt-0.5 size-5 shrink-0 text-pink-400" />
                            <div>
                                <dt class="text-sm text-ink-200">{{ t('Organiser') }}</dt>
                                <dd class="font-semibold">{{ event.organiser }}</dd>
                            </div>
                        </div>
                        <div v-if="event.price && !event.is_past" class="flex gap-3">
                            <Icon name="ticket" class="mt-0.5 size-5 shrink-0 text-pink-400" />
                            <div>
                                <dt class="text-sm text-ink-200">{{ t('Ticket') }}</dt>
                                <dd class="font-semibold">{{ event.price }}</dd>
                            </div>
                        </div>
                        <div v-if="event.division" class="flex gap-3">
                            <Icon name="layers" class="mt-0.5 size-5 shrink-0 text-pink-400" />
                            <div>
                                <dt class="text-sm text-ink-200">{{ t('Division') }}</dt>
                                <dd><Link :href="event.division_href" class="font-semibold underline decoration-pink-400/60">{{ event.division }}</Link></dd>
                            </div>
                        </div>

                        </dl>
                        <div class="mt-6 border-t border-white/10 pt-6">
                            <template v-if="primary">
                                <AppButton :href="primary.url" external icon="arrow-up-right" class="w-full justify-center">
                                    {{ primary.type === 'registration' ? t('Register Now') : primary.label }}
                                </AppButton>
                                <ul v-if="secondary.length" class="mt-4 space-y-2">
                                    <li v-for="action in secondary" :key="action.type">
                                        <a :href="action.url" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 text-sm font-semibold text-pink-300 hover:text-white">
                                            {{ action.label }} <Icon name="arrow-up-right" class="size-4" /><span class="sr-only">({{ t('opens in a new tab') }})</span>
                                        </a>
                                    </li>
                                </ul>
                                <p class="mt-4 text-xs text-ink-200">{{ t('Registration, tickets and payment are processed securely on our digital event platform.') }}</p>
                            </template>
                            <p v-else class="rounded-full bg-white/10 px-5 py-3 text-center text-sm font-semibold">
                                {{ event.is_past ? t('This event has ended') : event.registration_label }}
                            </p>
                        </div>
                    </div>
                </div>
            </aside>
        </section>

        <section v-if="more.length" class="bg-mist py-16 sm:py-20">
            <div class="container-site">
                <h2 class="text-3xl font-bold text-ink-900">{{ t('More upcoming events') }}</h2>
                <ul class="mt-10 space-y-5">
                    <li v-for="item in more" :key="item.slug"><EventCard :event="item" /></li>
                </ul>
            </div>
        </section>

        <CtaBand />
    </PublicLayout>
</template>
