<script setup>
import { useTrans } from '@/composables/useTrans';
import AppButton from '../ui/AppButton.vue';
import BrandStripes from '../ui/BrandStripes.vue';

const { t } = useTrans();
</script>

<template>
    <section class="bg-mist py-16 sm:py-20">
        <div class="container-site flex flex-col items-start justify-between gap-8 lg:flex-row lg:items-center">
            <div>
                <BrandStripes tone="light" class="mb-5 h-5 w-auto" />
                <h2 class="text-3xl font-bold text-ink-900">{{ t("Let's Create Something Extraordinary.") }}</h2>
                <p class="mt-3 max-w-2xl text-lg text-slate-text">
                    {{ t('Tell us about your requirements and a consultant will get back to you.') }}
                </p>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row">
                <AppButton href="/get-a-proposal" icon="arrow-right">{{ t('Get a Proposal') }}</AppButton>
                <AppButton href="/contact-us" variant="outline">{{ t('Contact Us') }}</AppButton>
            </div>
        </div>
    </section>
</template>
