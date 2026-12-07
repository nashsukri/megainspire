<script setup>
import Link from '@/Components/ui/LocaleLink.vue';
import { useTrans } from '@/composables/useTrans';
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
    <section class="relative overflow-hidden bg-navy-950 py-16 sm:py-20">
        <div class="pointer-events-none absolute -top-32 right-0 size-[28rem] rounded-full bg-gold-400/10 blur-3xl" aria-hidden="true" />
        <div class="container-site relative">
            <nav v-if="breadcrumbs.length" :aria-label="t('Breadcrumb')" class="mb-8">
                <ol class="flex flex-wrap items-center gap-2 text-sm text-navy-200">
                    <li><Link href="/" class="hover:text-white">{{ t('Home') }}</Link></li>
                    <li v-for="(crumb, i) in breadcrumbs" :key="i" class="flex items-center gap-2">
                        <Icon name="chevron-right" class="size-3.5 text-navy-600" />
                        <Link v-if="crumb.href" :href="crumb.href" class="hover:text-white">{{ crumb.label }}</Link>
                        <span v-else aria-current="page" class="text-white">{{ crumb.label }}</span>
                    </li>
                </ol>
            </nav>
            <p v-if="eyebrow" class="eyebrow text-gold-400">{{ eyebrow }}</p>
            <h1 class="mt-4 max-w-4xl text-4xl leading-tight font-extrabold text-white sm:text-5xl">{{ title }}</h1>
            <p v-if="intro" class="mt-6 max-w-2xl text-lg leading-relaxed text-navy-200">{{ intro }}</p>
            <slot />
        </div>
    </section>
</template>
