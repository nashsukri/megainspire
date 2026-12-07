<script setup>
import Link from '@/Components/ui/LocaleLink.vue';
import CtaBand from '@/Components/layout/CtaBand.vue';
import PageHeader from '@/Components/layout/PageHeader.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import Icon from '@/Components/ui/Icon.vue';
import { useTrans } from '@/composables/useTrans';
import PublicLayout from '@/Layouts/PublicLayout.vue';

defineProps({
    division: { type: Object, required: true },
    others: { type: Array, default: () => [] },
});

const { t } = useTrans();
</script>

<template>
    <PublicLayout>
        <PageHeader
            :eyebrow="division.type === 'core' ? t('Our Solutions') : t('Supporting all divisions')"
            :title="division.name"
            :intro="division.tagline"
            :breadcrumbs="[{ label: t('Our Solutions'), href: '/solutions' }, { label: division.name }]"
        >
            <div class="mt-10 flex flex-col gap-4 sm:flex-row">
                <AppButton href="/get-a-proposal" icon="arrow-right">{{ t('Get a Proposal') }}</AppButton>
                <AppButton href="/contact-us" variant="outline-light">{{ t('Contact Us') }}</AppButton>
            </div>
        </PageHeader>

        <section class="container-site grid gap-14 py-16 sm:py-24 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <p class="text-xl leading-relaxed font-medium text-navy-900">{{ division.summary }}</p>
                <p v-if="division.description" class="mt-6 leading-relaxed text-slate-text">{{ division.description }}</p>
                <p v-if="division.slug === 'digital-event-solutions'" class="mt-6 rounded-2xl bg-mist p-5 text-sm leading-relaxed text-slate-text">
                    {{ t('Registration, ticketing, payments, QR check-in, affiliate management and e-certificates are delivered on the BCL.my platform. Mega Inspire sets up and manages your event on BCL.my.') }}
                </p>
            </div>
            <div class="lg:col-span-7">
                <h2 class="text-2xl font-bold text-navy-900">{{ t('Services') }}</h2>
                <ul class="mt-6 grid gap-4 sm:grid-cols-2">
                    <li
                        v-for="(service, i) in division.services"
                        :key="service.slug"
                        v-reveal="(i % 2) * 70"
                        class="flex items-start gap-4 rounded-2xl border border-navy-900/10 p-5"
                    >
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-navy-900 text-gold-400">
                            <Icon name="check" class="size-5" />
                        </span>
                        <span class="pt-2 font-semibold text-navy-900">{{ service.name }}</span>
                    </li>
                </ul>
            </div>
        </section>

        <section v-if="others.length" class="border-t border-navy-900/10 py-16">
            <div class="container-site">
                <h2 class="text-2xl font-bold text-navy-900">{{ t('Explore other solutions') }}</h2>
                <ul class="mt-8 grid gap-4 sm:grid-cols-3">
                    <li v-for="item in others" :key="item.slug">
                        <Link :href="item.href" class="group flex items-center gap-4 rounded-2xl bg-mist p-5 transition hover:bg-navy-900">
                            <span class="flex size-11 items-center justify-center rounded-xl bg-white text-navy-900 group-hover:bg-gold-400">
                                <Icon :name="item.icon" class="size-5" />
                            </span>
                            <span class="font-semibold text-navy-900 group-hover:text-white">{{ item.name }}</span>
                        </Link>
                    </li>
                </ul>
            </div>
        </section>
        <CtaBand />
    </PublicLayout>
</template>
