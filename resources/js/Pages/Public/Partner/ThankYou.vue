<script setup>
import AppButton from '@/Components/ui/AppButton.vue';
import Icon from '@/Components/ui/Icon.vue';
import { useTrans } from '@/composables/useTrans';
import PublicLayout from '@/Layouts/PublicLayout.vue';

defineProps({ reference: { type: String, required: true } });
const { t } = useTrans();
</script>

<template>
    <PublicLayout>
        <section class="container-site py-20 sm:py-28">
            <div class="mx-auto max-w-2xl text-center">
                <span class="mx-auto flex size-16 items-center justify-center rounded-full bg-gold-100 text-gold-800">
                    <Icon name="check-circle" class="size-9" />
                </span>
                <h1 class="mt-8 text-4xl font-extrabold text-navy-900 sm:text-5xl">{{ t('Thank you — application received') }}</h1>
                <p class="mt-6 text-lg leading-relaxed text-slate-text">
                    {{ t('A confirmation has been sent to your email address. Our team will review your application and contact you if further information is needed.') }}
                </p>
                <div class="mx-auto mt-10 max-w-sm rounded-3xl border border-navy-900/10 bg-mist p-6">
                    <p class="text-sm font-semibold tracking-widest text-slate-text uppercase">{{ t('Your reference number') }}</p>
                    <p class="mt-2 font-display text-3xl font-bold tracking-wide text-navy-900" data-testid="reference">{{ reference }}</p>
                    <p class="mt-2 text-sm text-slate-text">{{ t('Please quote this number in any correspondence.') }}</p>
                </div>
                <div class="mt-10 flex flex-col justify-center gap-4 sm:flex-row">
                    <AppButton href="/" variant="dark">{{ t('Back to Home') }}</AppButton>
                    <AppButton href="/solutions" variant="outline">{{ t('Explore Our Solutions') }}</AppButton>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
