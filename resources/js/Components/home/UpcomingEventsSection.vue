<script setup>
import EventCard from '../cards/EventCard.vue';
import AppButton from '../ui/AppButton.vue';
import SectionHeading from '../ui/SectionHeading.vue';

defineProps({
    section: { type: Object, required: true },
    events: { type: Array, default: () => [] },
});
</script>

<template>
    <section v-if="events.length" class="py-20 sm:py-28">
        <div class="container-site">
            <div v-reveal class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                <SectionHeading :eyebrow="section.subtitle" :title="section.title" :intro="section.body" />
                <AppButton v-if="section.content?.cta" :href="section.content.cta.href" variant="outline" icon="arrow-right" class="shrink-0">
                    {{ section.content.cta.label }}
                </AppButton>
            </div>

            <ul class="mt-14 space-y-5">
                <li v-for="(event, i) in events" :key="event.slug" v-reveal="i * 90">
                    <EventCard :event="event" />
                </li>
            </ul>
        </div>
    </section>
</template>
