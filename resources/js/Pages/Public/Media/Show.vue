<script setup>
import MediaCard from '@/Components/cards/MediaCard.vue';
import CtaBand from '@/Components/layout/CtaBand.vue';
import PageHeader from '@/Components/layout/PageHeader.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import Icon from '@/Components/ui/Icon.vue';
import MediaImage from '@/Components/ui/MediaImage.vue';
import { useTrans } from '@/composables/useTrans';
import { mediaTypeLabel } from '@/lib/mediaTypes';
import PublicLayout from '@/Layouts/PublicLayout.vue';

defineProps({
    post: { type: Object, required: true },
    related: { type: Array, default: () => [] },
});

const { t } = useTrans();
</script>

<template>
    <PublicLayout>
        <PageHeader
            :eyebrow="t(mediaTypeLabel(post.type))"
            :title="post.title"
            :intro="post.excerpt"
            :breadcrumbs="[{ label: t('Media Centre'), href: '/media-centre' }, { label: post.title }]"
        />

        <article class="container-site max-w-4xl py-14 sm:py-20">
            <p v-if="post.date_label" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-text">
                <Icon name="calendar" class="size-4 text-pink-700" />
                <span>{{ t('Published') }}</span>
                <time :datetime="post.date">{{ post.date_label }}</time>
            </p>

            <MediaImage
                v-if="post.image"
                :src="post.image"
                :srcset="post.image_srcset"
                :alt="post.title"
                eager
                class="mt-6 aspect-[16/9] rounded-3xl"
                sizes="(min-width: 896px) 896px, 100vw"
            />

            <!-- Video links open on the video site: the site's security policy allows no embedded third-party players. -->
            <div v-if="post.video_url" class="mt-8 flex flex-col items-start gap-4 rounded-3xl bg-ink-950 p-8 text-white sm:flex-row sm:items-center sm:justify-between">
                <p class="flex items-center gap-3 font-semibold">
                    <Icon name="play" class="size-8 shrink-0 text-pink-400" />
                    {{ t('This story includes a video.') }}
                </p>
                <AppButton :href="post.video_url" external icon="external">{{ t('Watch the video') }}</AppButton>
            </div>

            <!-- Staff-authored HTML, sanitised server-side (RichText). -->
            <div v-if="post.body" class="prose-brand mt-10 max-w-none" v-html="post.body" />
        </article>

        <section v-if="related.length" class="bg-mist py-16 sm:py-20">
            <div class="container-site">
                <h2 class="text-3xl font-bold text-ink-900">{{ t('More from the Media Centre') }}</h2>
                <ul class="mt-10 grid gap-8 md:grid-cols-2 lg:grid-cols-3">
                    <li v-for="item in related" :key="item.slug"><MediaCard :post="item" /></li>
                </ul>
            </div>
        </section>

        <CtaBand />
    </PublicLayout>
</template>
