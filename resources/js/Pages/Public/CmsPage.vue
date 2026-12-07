<script setup>
import CtaBand from '@/Components/layout/CtaBand.vue';
import PageHeader from '@/Components/layout/PageHeader.vue';
import { useTrans } from '@/composables/useTrans';
import PublicLayout from '@/Layouts/PublicLayout.vue';

defineProps({ page: { type: Object, required: true } });

const { t } = useTrans();
</script>

<template>
    <PublicLayout>
        <PageHeader :title="page.title" :intro="page.excerpt" :breadcrumbs="[{ label: page.title }]" />
        <article class="container-site py-16 sm:py-20">
            <!-- Staff-authored HTML, sanitised server-side (App\Modules\Core\Support\RichText). -->
            <div class="prose-brand mx-auto max-w-3xl" v-html="page.body" />
            <p v-if="page.template === 'legal' && page.updated_at" class="mx-auto mt-12 max-w-3xl text-sm text-slate-text">
                {{ t('Last updated: :date', { date: page.updated_at }) }}
            </p>
        </article>
        <CtaBand v-if="page.template !== 'legal'" />
    </PublicLayout>
</template>
