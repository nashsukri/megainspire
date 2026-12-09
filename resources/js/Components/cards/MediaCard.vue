<script setup>
import Link from '@/Components/ui/LocaleLink.vue';
import { useTrans } from '@/composables/useTrans';
import { mediaTypeLabel } from '@/lib/mediaTypes';
import Icon from '../ui/Icon.vue';
import MediaImage from '../ui/MediaImage.vue';

defineProps({
    post: { type: Object, required: true },
    headingLevel: { type: String, default: 'h3' },
});

const { t } = useTrans();
</script>

<template>
    <article class="group relative flex h-full flex-col overflow-hidden rounded-3xl bg-white ring-1 ring-ink-900/5 transition hover:shadow-xl">
        <MediaImage
            :src="post.image"
            :srcset="post.image_srcset"
            sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
            :alt="post.title"
            :icon="post.has_video ? 'play' : 'newspaper'"
            class="aspect-[16/10]"
            img-class="transition duration-500 group-hover:scale-105"
        >
            <span class="absolute top-4 left-4 rounded-full bg-white/95 px-3 py-1 text-xs font-semibold text-ink-900">{{
                t(mediaTypeLabel(post.type))
            }}</span>
            <span v-if="post.has_video && post.image" class="absolute inset-0 flex items-center justify-center" aria-hidden="true">
                <Icon name="play" class="size-14 text-white drop-shadow-lg" />
            </span>
        </MediaImage>
        <div class="flex flex-1 flex-col p-7">
            <p v-if="post.date_label" class="inline-flex items-center gap-1.5 text-sm text-slate-text">
                <Icon name="calendar" class="size-4 text-pink-700" />
                <time :datetime="post.date">{{ post.date_label }}</time>
            </p>
            <component :is="headingLevel" class="mt-3 text-xl font-bold text-ink-900">
                <Link
                    :href="post.href"
                    class="after:absolute after:inset-0 focus:outline-none focus-visible:after:rounded-3xl focus-visible:after:outline-2 focus-visible:after:outline-pink-500"
                >
                    {{ post.title }}
                </Link>
            </component>
            <p v-if="post.excerpt" class="mt-3 line-clamp-3 leading-relaxed text-slate-text">{{ post.excerpt }}</p>
            <span class="mt-auto inline-flex items-center gap-1.5 pt-6 text-sm font-semibold text-pink-700" aria-hidden="true">
                {{ post.has_video ? t('Watch the video') : t('Read more') }} <Icon name="arrow-right" class="size-4" />
            </span>
        </div>
    </article>
</template>
