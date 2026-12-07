<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import SiteFooter from '@/Components/layout/SiteFooter.vue';
import SiteHeader from '@/Components/layout/SiteHeader.vue';
import WhatsAppFloat from '@/Components/layout/WhatsAppFloat.vue';
import { useTrans } from '@/composables/useTrans';

const page = usePage();
const { t } = useTrans();
const seo = computed(() => page.props.seo ?? {});
</script>

<template>
    <!-- Keeps <title> and description in sync on client-side navigation; initial values are server-rendered. -->
    <Head>
        <title>{{ seo.title }}</title>
        <meta v-if="seo.description" head-key="description" name="description" :content="seo.description" />
    </Head>

    <a href="#main" class="skip-link">{{ t('Skip to main content') }}</a>
    <div class="flex min-h-screen flex-col">
        <SiteHeader />
        <main id="main" tabindex="-1" class="flex-1 focus:outline-none">
            <slot />
        </main>
        <SiteFooter />
    </div>
    <WhatsAppFloat />
</template>
