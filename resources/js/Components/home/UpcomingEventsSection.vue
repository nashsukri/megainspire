<script setup>
import { Link } from '@inertiajs/vue3';
import { useTrans } from '@/composables/useTrans';
import AppButton from '../ui/AppButton.vue';
import Icon from '../ui/Icon.vue';
import SectionHeading from '../ui/SectionHeading.vue';

defineProps({
    section: { type: Object, required: true },
    events: { type: Array, default: () => [] },
});

const { t } = useTrans();
</script>

<template>
    <section v-if="events.length" class="py-20 sm:py-28">
        <div class="container-site">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between" v-reveal>
                <SectionHeading :eyebrow="section.subtitle" :title="section.title" :intro="section.body" />
                <AppButton v-if="section.content?.cta" :href="section.content.cta.href" variant="outline" icon="arrow-right" class="shrink-0">
                    {{ section.content.cta.label }}
                </AppButton>
            </div>

            <ul class="mt-14 space-y-5">
                <li v-for="(event, i) in events" :key="event.slug" v-reveal="i * 90">
                    <article
                        class="grid items-center gap-6 rounded-3xl border border-navy-900/10 p-6 transition hover:border-gold-400/60 hover:shadow-lg sm:p-8 md:grid-cols-[auto_1fr_auto]"
                    >
                        <time
                            :datetime="event.starts_at"
                            class="flex size-24 flex-col items-center justify-center rounded-2xl bg-navy-900 text-white"
                        >
                            <span class="font-display text-3xl leading-none font-bold">{{ event.day }}</span>
                            <span class="mt-1 text-sm font-semibold tracking-widest text-gold-400 uppercase">{{ event.month }}</span>
                        </time>

                        <div>
                            <h3 class="text-xl font-bold text-navy-900 sm:text-2xl">
                                <Link :href="event.href" class="hover:text-gold-700">{{ event.title }}</Link>
                            </h3>
                            <p class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-text">
                                <span class="inline-flex items-center gap-1.5">
                                    <Icon name="calendar" class="size-4 text-gold-700" />
                                    {{ event.date_label }}<template v-if="event.time_label">, {{ event.time_label }}</template>
                                </span>
                                <span v-if="event.venue || event.city" class="inline-flex items-center gap-1.5">
                                    <Icon name="map-pin" class="size-4 text-gold-700" />
                                    {{ [event.venue, event.city].filter(Boolean).join(', ') }}
                                </span>
                                <span v-if="event.price" class="inline-flex items-center gap-1.5">
                                    <Icon name="ticket" class="size-4 text-gold-700" /> {{ event.price }}
                                </span>
                            </p>
                            <p v-if="event.organiser" class="mt-2 text-sm text-slate-text">
                                {{ t('Organised by :name', { name: event.organiser }) }}
                            </p>
                        </div>

                        <div class="flex flex-col items-stretch gap-2 sm:flex-row md:flex-col md:items-end">
                            <AppButton v-if="event.registration_url" :href="event.registration_url" external icon="arrow-up-right">
                                {{ t('Register Now') }}
                            </AppButton>
                            <span
                                v-else
                                class="inline-flex items-center justify-center rounded-full bg-mist px-5 py-3 text-sm font-semibold text-navy-900"
                            >
                                {{ event.registration_label }}
                            </span>
                            <span v-if="event.registration_url" class="text-center text-xs text-slate-text md:text-right">
                                {{ t('Secure registration via BCL.my') }}
                            </span>
                        </div>
                    </article>
                </li>
            </ul>
        </div>
    </section>
</template>
