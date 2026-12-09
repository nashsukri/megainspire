<script setup>
import Link from '@/Components/ui/LocaleLink.vue';
import { useTrans } from '@/composables/useTrans';
import BrandStripes from '../ui/BrandStripes.vue';
import WaveText from '@/Components/ui/WaveText.vue';
import Icon from '../ui/Icon.vue';

defineProps({
    title: { type: String, required: true },
    eyebrow: { type: String, default: null },
    intro: { type: String, default: null },
    breadcrumbs: { type: Array, default: () => [] }, // [{ label, href }]
});

const { t } = useTrans();
</script>

<template>
    <section class="relative overflow-hidden bg-ink-950 py-16 sm:py-20">
        <BrandStripes variant="corner" class="pointer-events-none absolute right-0 bottom-0 h-40 w-72 sm:h-56 sm:w-[26rem]" />
        <div class="container-site relative">
            <nav v-if="breadcrumbs.length" :aria-label="t('Breadcrumb')" class="mb-8">
                <ol class="flex flex-wrap items-center gap-2 text-sm text-ink-200">
                    <li>
                        <Link href="/" class="hover:text-white">{{ t('Home') }}</Link>
                    </li>
                    <li v-for="(crumb, i) in breadcrumbs" :key="i" class="flex items-center gap-2">
                        <Icon name="chevron-right" class="size-3.5 text-ink-600" />
                        <Link v-if="crumb.href" :href="crumb.href" class="hover:text-white">{{ crumb.label }}</Link>
                        <span v-else aria-current="page" class="text-white">{{ crumb.label }}</span>
                    </li>
                </ol>
            </nav>
            <p v-if="eyebrow" class="eyebrow text-pink-400"><WaveText :text="eyebrow" :step="18" /></p>
            <h1 class="mt-4 max-w-4xl text-4xl leading-tight font-extrabold text-white sm:text-5xl">
                <WaveText :text="title" :delay="eyebrow ? 220 : 0" />
            </h1>
            <p v-if="intro" class="mt-6 max-w-2xl text-lg leading-relaxed text-ink-200">{{ intro }}</p>
            <slot />
        </div>
    </section>
</template>
