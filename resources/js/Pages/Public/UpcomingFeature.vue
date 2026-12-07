<script setup>
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import PageHeader from '@/Components/layout/PageHeader.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import Icon from '@/Components/ui/Icon.vue';
import { useTrans } from '@/composables/useTrans';
import PublicLayout from '@/Layouts/PublicLayout.vue';

defineProps({
    feature: { type: String, required: true },
    title: { type: String, required: true },
    description: { type: String, required: true },
});

const page = usePage();
const { t } = useTrans();
const contact = computed(() => page.props.contact ?? {});
const telHref = (phone) => `tel:${String(phone).replace(/[^\d+]/g, '')}`;
</script>

<template>
    <PublicLayout>
        <PageHeader :title="title" :intro="description" :breadcrumbs="[{ label: title }]" />
        <section class="container-site py-16 sm:py-24">
            <div class="mx-auto max-w-3xl rounded-3xl bg-mist p-8 sm:p-12">
                <h2 class="text-2xl font-bold text-navy-900">{{ t('Reach our team directly') }}</h2>
                <ul class="mt-8 space-y-5">
                    <li v-if="contact.whatsapp_url">
                        <AppButton :href="contact.whatsapp_url" icon-left="whatsapp" variant="dark">{{ t('Chat on WhatsApp') }}</AppButton>
                    </li>
                    <li v-if="contact.email" class="flex items-center gap-3 text-navy-900">
                        <Icon name="mail" class="size-5 text-gold-700" />
                        <a :href="`mailto:${contact.email}`" class="font-semibold hover:text-gold-700">{{ contact.email }}</a>
                    </li>
                    <li v-if="contact.phone" class="flex items-center gap-3 text-navy-900">
                        <Icon name="phone" class="size-5 text-gold-700" />
                        <a :href="telHref(contact.phone)" class="font-semibold hover:text-gold-700">{{ contact.phone }}</a>
                    </li>
                    <li v-if="!contact.whatsapp_url && !contact.email && !contact.phone" class="text-slate-text">
                        {{ t('Contact details will be published shortly.') }}
                    </li>
                </ul>
                <p v-if="feature === 'client_login'" class="mt-10 border-t border-navy-900/10 pt-6 text-sm text-slate-text">
                    {{ t('Mega Inspire staff:') }}
                    <a href="/admin" class="font-semibold text-navy-900 underline hover:text-gold-700">{{ t('sign in to InspireONE') }}</a>
                </p>
            </div>
        </section>
    </PublicLayout>
</template>
