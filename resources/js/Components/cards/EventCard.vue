<script setup>
import Link from '@/Components/ui/LocaleLink.vue';
import { useTrans } from '@/composables/useTrans';
import AppButton from '../ui/AppButton.vue';
import Icon from '../ui/Icon.vue';

defineProps({
    event: { type: Object, required: true },
    headingLevel: { type: String, default: 'h3' },
    past: { type: Boolean, default: false },
});

const { t } = useTrans();
</script>

<template>
    <article
        class="grid items-center gap-6 rounded-3xl border border-ink-900/10 bg-white p-6 transition hover:border-pink-400/60 hover:shadow-lg sm:p-8 md:grid-cols-[auto_1fr_auto]"
    >
        <time
            :datetime="event.starts_at"
            :class="['flex size-24 flex-col items-center justify-center rounded-2xl', past ? 'bg-mist text-ink-900' : 'bg-ink-900 text-white']"
        >
            <span class="font-display text-3xl leading-none font-bold">{{ event.day }}</span>
            <span :class="['mt-1 text-sm font-semibold tracking-widest uppercase', past ? 'text-pink-800' : 'text-pink-400']">{{ event.month }}</span>
        </time>

        <div>
            <component :is="headingLevel" class="text-xl font-bold text-ink-900 sm:text-2xl">
                <Link :href="event.href" class="hover:text-pink-700">{{ event.title }}</Link>
            </component>
            <p class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-text">
                <span class="inline-flex items-center gap-1.5">
                    <Icon name="calendar" class="size-4 text-pink-700" />
                    {{ event.date_label }}<template v-if="event.time_label">, {{ event.time_label }}</template>
                </span>
                <span v-if="event.venue || event.city" class="inline-flex items-center gap-1.5">
                    <Icon name="map-pin" class="size-4 text-pink-700" />
                    {{ [event.venue, event.city].filter(Boolean).join(', ') }}
                </span>
                <span v-if="event.price && !past" class="inline-flex items-center gap-1.5">
                    <Icon name="ticket" class="size-4 text-pink-700" /> {{ event.price }}
                </span>
            </p>
            <p v-if="event.organiser" class="mt-2 text-sm text-slate-text">{{ t('Organised by :name', { name: event.organiser }) }}</p>
        </div>

        <div class="flex flex-col items-stretch gap-2 sm:flex-row md:flex-col md:items-end">
            <template v-if="past">
                <AppButton :href="event.href" variant="outline" size="sm" icon="arrow-right">{{ t('View details') }}</AppButton>
            </template>
            <template v-else>
                <AppButton v-if="event.registration_url" :href="event.registration_url" external icon="arrow-up-right">{{
                    t('Register Now')
                }}</AppButton>
                <span v-else class="inline-flex items-center justify-center rounded-full bg-mist px-5 py-3 text-sm font-semibold text-ink-900">
                    {{ event.registration_label }}
                </span>
                <span v-if="event.registration_url" class="text-center text-xs text-slate-text md:text-right">{{
                    t('Secure online registration')
                }}</span>
            </template>
        </div>
    </article>
</template>
