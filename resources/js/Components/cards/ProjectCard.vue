<script setup>
import Link from '@/Components/ui/LocaleLink.vue';
import Icon from '../ui/Icon.vue';
import MediaImage from '../ui/MediaImage.vue';

defineProps({
    project: { type: Object, required: true },
    headingLevel: { type: String, default: 'h3' },
});
</script>

<template>
    <article class="group relative flex h-full flex-col overflow-hidden rounded-3xl bg-white ring-1 ring-ink-900/5 transition hover:shadow-xl">
        <MediaImage
            :src="project.image"
            :srcset="project.image_srcset"
            sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
            :alt="project.title"
            class="aspect-[4/3]"
            img-class="transition duration-500 group-hover:scale-105"
        >
            <span
                v-if="project.category || project.division"
                class="absolute top-4 left-4 rounded-full bg-white/95 px-3 py-1 text-xs font-semibold text-ink-900"
            >
                {{ project.category || project.division }}
            </span>
        </MediaImage>
        <div class="flex flex-1 flex-col p-7">
            <p class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-text">
                <span v-if="project.event_date" class="inline-flex items-center gap-1.5">
                    <Icon name="calendar" class="size-4 text-pink-700" /> {{ project.event_date }}
                </span>
                <span v-if="project.location" class="inline-flex items-center gap-1.5">
                    <Icon name="map-pin" class="size-4 text-pink-700" /> {{ project.location }}
                </span>
            </p>
            <component :is="headingLevel" class="mt-3 text-xl font-bold text-ink-900">
                <Link
                    :href="project.href"
                    class="after:absolute after:inset-0 focus:outline-none focus-visible:after:rounded-3xl focus-visible:after:outline-2 focus-visible:after:outline-pink-500"
                >
                    {{ project.title }}
                </Link>
            </component>
            <p v-if="project.summary" class="mt-3 line-clamp-3 leading-relaxed text-slate-text">{{ project.summary }}</p>
            <ul v-if="project.services?.length" class="mt-auto flex flex-wrap gap-2 pt-6">
                <li
                    v-for="service in project.services.slice(0, 3)"
                    :key="service"
                    class="rounded-full bg-mist px-3 py-1 text-xs font-medium text-ink-900"
                >
                    {{ service }}
                </li>
            </ul>
        </div>
    </article>
</template>
