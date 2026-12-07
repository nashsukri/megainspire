<script setup>
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import CtaBand from '@/Components/layout/CtaBand.vue';
import PageHeader from '@/Components/layout/PageHeader.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import Icon from '@/Components/ui/Icon.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import { useTrans } from '@/composables/useTrans';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { useLocalePath } from '@/composables/useLocalePath';

const props = defineProps({
    categories: { type: Array, required: true },
    states: { type: Array, required: true },
    partners: { type: Object, required: true },
    hasListedPartners: { type: Boolean, default: false },
    filters: { type: Object, required: true },
});

const { t } = useTrans();
const { lp } = useLocalePath();

const icons = {
    'event-vendor': 'store',
    supplier: 'truck',
    'event-production-company': 'layers',
    'audio-visual-provider': 'device',
    'catering-provider': 'sparkles',
    'venue-hotel': 'map-pin',
    'photographer-videographer': 'photo',
    'printing-advertising': 'clipboard',
    'emcee-host': 'microphone',
    'artist-performer': 'star',
    'trainer-facilitator': 'academic',
    'freelance-event-crew': 'users',
    'transportation-logistics': 'truck',
    'other-service-provider': 'link',
};

const category = ref(props.filters.category ?? '');
const state = ref(props.filters.state ?? '');
const applyFilters = () => {
    router.get(lp('/partner-network'), { category: category.value || undefined, state: state.value || undefined }, { preserveScroll: true, preserveState: true, only: ['partners', 'filters'] });
};
const filtered = computed(() => Boolean(props.filters.category || props.filters.state));

const steps = computed(() => [
    { icon: 'clipboard', title: t('Register'), text: t('Submit your business details, service categories, coverage areas and supporting documents.') },
    { icon: 'shield', title: t('Verification'), text: t('Our team reviews your application and may contact you to verify your details.') },
    { icon: 'target', title: t('Engagement'), text: t('Approved partners are considered when a client requirement matches their services and coverage.') },
]);
</script>

<template>
    <PublicLayout>
        <PageHeader
            :eyebrow="t('Partner Network')"
            :title="t('The Mega Inspire Partner Network')"
            :intro="t('We connect clients with qualified providers across Malaysia: vendors, suppliers, production companies, venues, talents, trainers and event crew.')"
            :breadcrumbs="[{ label: t('Partner Network') }]"
        />

        <!-- Categories we source from -->
        <section class="py-16 sm:py-20">
            <div class="container-site">
                <div class="max-w-3xl">
                    <h2 class="text-3xl font-bold text-navy-900 sm:text-4xl">{{ t('Who we work with') }}</h2>
                    <p class="mt-4 text-lg text-slate-text">
                        {{ t('Mega Inspire is an intermediary: we consult, connect and coordinate the right providers for each requirement, so clients deal with one accountable point of contact.') }}
                    </p>
                </div>
                <ul class="mt-12 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7">
                    <li v-for="item in categories" :key="item.slug" class="flex flex-col items-start rounded-2xl bg-mist p-5">
                        <span class="flex size-11 items-center justify-center rounded-xl bg-navy-900 text-gold-400">
                            <Icon :name="icons[item.slug] ?? 'users'" class="size-5" />
                        </span>
                        <h3 class="mt-4 text-sm font-semibold text-navy-900">{{ item.name }}</h3>
                    </li>
                </ul>
            </div>
        </section>

        <!-- Listed partners (approved + consented + listed by a reviewer). Hidden entirely when none. -->
        <section v-if="hasListedPartners" class="bg-mist py-16 sm:py-20" aria-labelledby="directory-heading">
            <div class="container-site">
                <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <h2 id="directory-heading" class="text-3xl font-bold text-navy-900">{{ t('Featured partners') }}</h2>
                        <p class="mt-2 text-slate-text">{{ t('Approved partners who agreed to be listed. Contact them through Mega Inspire.') }}</p>
                    </div>
                    <form :action="lp('/partner-network')" method="get" class="flex flex-col gap-3 sm:flex-row" @submit.prevent="applyFilters">
                        <label class="sr-only" for="filter-category">{{ t('Service category') }}</label>
                        <select id="filter-category" v-model="category" name="category" class="form-control sm:w-60" @change="applyFilters">
                            <option value="">{{ t('All categories') }}</option>
                            <option v-for="item in categories" :key="item.slug" :value="item.slug">{{ item.name }}</option>
                        </select>
                        <label class="sr-only" for="filter-state">{{ t('Coverage area') }}</label>
                        <select id="filter-state" v-model="state" name="state" class="form-control sm:w-52" @change="applyFilters">
                            <option value="">{{ t('All states') }}</option>
                            <option v-for="item in states" :key="item.value" :value="item.value">{{ item.label }}</option>
                        </select>
                        <noscript><button type="submit" class="rounded-full bg-navy-900 px-5 py-2 text-white">{{ t('Filter') }}</button></noscript>
                    </form>
                </div>

                <ul v-if="partners.data.length" class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <li v-for="(partner, i) in partners.data" :key="`${partner.name}-${i}`" class="flex flex-col rounded-3xl bg-white p-7 ring-1 ring-navy-900/5">
                        <h3 class="text-lg font-bold text-navy-900">{{ partner.name }}</h3>
                        <p v-if="partner.state" class="mt-1 flex items-center gap-1.5 text-sm text-slate-text">
                            <Icon name="map-pin" class="size-4 text-gold-700" /> {{ partner.state }}
                        </p>
                        <ul class="mt-4 flex flex-wrap gap-2">
                            <li v-for="name in partner.categories" :key="name" class="rounded-full bg-gold-100 px-3 py-1 text-xs font-semibold text-navy-900">{{ name }}</li>
                        </ul>
                        <p class="mt-auto pt-5 text-sm text-slate-text">
                            <span class="font-semibold text-navy-900">{{ t('Coverage') }}:</span> {{ partner.coverage.join(', ') }}
                        </p>
                    </li>
                </ul>
                <p v-else class="mt-10 rounded-2xl bg-white p-8 text-center text-slate-text">
                    {{ filtered ? t('No listed partners match these filters.') : t('No partners are listed yet.') }}
                </p>

                <Pagination :paginator="partners" />
            </div>
        </section>

        <!-- Join -->
        <section class="py-16 sm:py-20">
            <div class="container-site grid gap-12 lg:grid-cols-12 lg:items-center">
                <div class="lg:col-span-5">
                    <p class="eyebrow text-gold-800">{{ t('Become a Partner') }}</p>
                    <h2 class="mt-4 text-3xl font-bold text-navy-900 sm:text-4xl">{{ t('Grow with Mega Inspire') }}</h2>
                    <p class="mt-4 text-lg text-slate-text">
                        {{ t('Service providers can register to be considered for projects we coordinate. Registration does not guarantee approval or a minimum volume of work.') }}
                    </p>
                    <AppButton href="/become-a-partner" icon="arrow-right" class="mt-8">{{ t('Register as a Partner') }}</AppButton>
                </div>
                <ol class="grid gap-5 sm:grid-cols-3 lg:col-span-7">
                    <li v-for="(step, i) in steps" :key="step.title" class="rounded-3xl bg-navy-900 p-7 text-white">
                        <span class="flex size-11 items-center justify-center rounded-xl border border-gold-400/50 text-gold-400">
                            <Icon :name="step.icon" class="size-5" />
                        </span>
                        <h3 class="mt-5 text-lg font-bold"><span class="text-gold-400">{{ i + 1 }}.</span> {{ step.title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-navy-200">{{ step.text }}</p>
                    </li>
                </ol>
            </div>
        </section>

        <CtaBand />
    </PublicLayout>
</template>
