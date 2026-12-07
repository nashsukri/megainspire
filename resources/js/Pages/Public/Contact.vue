<script setup>
import { useForm, usePage } from '@inertiajs/vue3';
import Link from '@/Components/ui/LocaleLink.vue';
import { computed, nextTick, ref } from 'vue';
import ErrorSummary from '@/Components/form/ErrorSummary.vue';
import FormField from '@/Components/form/FormField.vue';
import Honeypot from '@/Components/form/Honeypot.vue';
import PageHeader from '@/Components/layout/PageHeader.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import Icon from '@/Components/ui/Icon.vue';
import { useTrans } from '@/composables/useTrans';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { useLocalePath } from '@/composables/useLocalePath';

const props = defineProps({
    formToken: { type: String, required: true },
    mapUrl: { type: String, default: null },
});

const { t } = useTrans();
const { lp } = useLocalePath();
const page = usePage();
const contact = computed(() => page.props.contact ?? {});
const success = computed(() => page.props.flash?.success);
const telHref = (phone) => `tel:${String(phone).replace(/[^\d+]/g, '')}`;

const form = useForm({
    name: '',
    email: '',
    phone: '',
    subject: '',
    message: '',
    privacy_consent: false,
    company_website: '',
    form_token: props.formToken,
});

const summary = ref(null);
const submit = () =>
    form.post(lp('/contact-us'), {
        preserveScroll: true,
        onSuccess: () => form.reset('name', 'email', 'phone', 'subject', 'message', 'privacy_consent'),
        onError: async () => {
            await nextTick();
            summary.value?.focus();
        },
    });
</script>

<template>
    <PublicLayout>
        <PageHeader
            :eyebrow="t('Contact Us')"
            :title="t('Let\'s talk about your next experience')"
            :intro="t('Speak with our team about your next event, entertainment experience or learning programme.')"
            :breadcrumbs="[{ label: t('Contact Us') }]"
        />

        <section class="container-site grid gap-12 py-14 sm:py-20 lg:grid-cols-12">
            <aside class="space-y-6 lg:col-span-5">
                <div class="rounded-3xl bg-navy-900 p-8 text-white sm:p-10">
                    <h2 class="text-2xl font-bold">{{ t('Get in touch') }}</h2>
                    <ul class="mt-8 space-y-6">
                        <li v-if="contact.phone" class="flex gap-4">
                            <Icon name="phone" class="size-6 shrink-0 text-gold-400" />
                            <div>
                                <p class="text-sm text-navy-200">{{ t('Phone') }}</p>
                                <a :href="telHref(contact.phone)" class="font-semibold hover:text-gold-300">{{ contact.phone }}</a>
                            </div>
                        </li>
                        <li v-if="contact.email" class="flex gap-4">
                            <Icon name="mail" class="size-6 shrink-0 text-gold-400" />
                            <div>
                                <p class="text-sm text-navy-200">{{ t('Email') }}</p>
                                <a :href="`mailto:${contact.email}`" class="font-semibold break-all hover:text-gold-300">{{ contact.email }}</a>
                            </div>
                        </li>
                        <li v-if="contact.address" class="flex gap-4">
                            <Icon name="map-pin" class="size-6 shrink-0 text-gold-400" />
                            <div>
                                <p class="text-sm text-navy-200">{{ t('Address') }}</p>
                                <p class="font-semibold whitespace-pre-line">{{ contact.address }}</p>
                                <a v-if="mapUrl" :href="mapUrl" target="_blank" rel="noopener noreferrer" class="mt-1 inline-block text-sm text-gold-400 underline">{{ t('View map') }}</a>
                            </div>
                        </li>
                        <li v-if="contact.business_hours" class="flex gap-4">
                            <Icon name="clock" class="size-6 shrink-0 text-gold-400" />
                            <div>
                                <p class="text-sm text-navy-200">{{ t('Business hours') }}</p>
                                <p class="font-semibold">{{ contact.business_hours }}</p>
                            </div>
                        </li>
                    </ul>
                    <AppButton v-if="contact.whatsapp_url" :href="contact.whatsapp_url" icon-left="whatsapp" class="mt-10">{{ t('Chat on WhatsApp') }}</AppButton>
                </div>
                <div class="rounded-3xl bg-gold-100 p-8">
                    <h2 class="text-lg font-bold text-navy-900">{{ t('Planning an event or programme?') }}</h2>
                    <p class="mt-2 text-slate-text">{{ t('Use our proposal form so we can capture the details a consultant needs.') }}</p>
                    <AppButton href="/get-a-proposal" variant="dark" size="sm" icon="arrow-right" class="mt-5">{{ t('Get a Proposal') }}</AppButton>
                </div>
            </aside>

            <div class="lg:col-span-7">
                <div v-if="success" class="mb-8 flex gap-3 rounded-2xl border border-green-200 bg-green-50 p-5 text-green-900" role="status">
                    <Icon name="check-circle" class="size-6 shrink-0" />
                    <p>{{ success }}</p>
                </div>

                <form class="relative space-y-6" novalidate @submit.prevent="submit">
                    <h2 class="font-display text-2xl font-bold text-navy-900">{{ t('Send us a message') }}</h2>
                    <ErrorSummary ref="summary" :errors="form.errors" />
                    <Honeypot v-model="form.company_website" />
                    <div class="grid gap-6 sm:grid-cols-2">
                        <FormField id="name" :label="t('Full Name')" :error="form.errors.name" required v-slot="f">
                            <input :id="f.id" v-model="form.name" type="text" class="form-control" autocomplete="name" maxlength="150" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                        </FormField>
                        <FormField id="email" :label="t('Email Address')" :error="form.errors.email" required v-slot="f">
                            <input :id="f.id" v-model="form.email" type="email" class="form-control" autocomplete="email" maxlength="190" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                        </FormField>
                        <FormField id="phone" :label="t('Phone Number')" :error="form.errors.phone" v-slot="f">
                            <input :id="f.id" v-model="form.phone" type="tel" class="form-control" autocomplete="tel" maxlength="20" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                        </FormField>
                        <FormField id="subject" :label="t('Subject')" :error="form.errors.subject" v-slot="f">
                            <input :id="f.id" v-model="form.subject" type="text" class="form-control" maxlength="200" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                        </FormField>
                        <FormField id="message" :label="t('Message')" :error="form.errors.message" required v-slot="f" class="sm:col-span-2">
                            <textarea :id="f.id" v-model="form.message" rows="6" maxlength="5000" class="form-control" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                        </FormField>
                    </div>
                    <div>
                        <label class="flex items-start gap-3">
                            <input id="privacy_consent" v-model="form.privacy_consent" type="checkbox" class="mt-1 size-5 shrink-0 accent-navy-900" :aria-invalid="form.errors.privacy_consent ? 'true' : undefined" />
                            <span class="text-sm leading-relaxed">
                                {{ t('I agree to the') }}
                                <Link href="/privacy-policy" class="font-semibold text-navy-900 underline">{{ t('Privacy Policy') }}</Link>
                                {{ t('and consent to Mega Inspire using my details to respond to this message.') }}
                                <span class="text-red-700" aria-hidden="true">*</span>
                            </span>
                        </label>
                        <p v-if="form.errors.privacy_consent" class="mt-2 text-sm font-medium text-red-700" role="alert">{{ form.errors.privacy_consent }}</p>
                    </div>
                    <p v-if="form.errors.form_token" class="rounded-xl bg-red-50 p-4 text-sm text-red-800" role="alert">{{ form.errors.form_token }}</p>
                    <AppButton type="submit" size="lg" :disabled="form.processing" icon="arrow-right">
                        {{ form.processing ? t('Sending…') : t('Send Message') }}
                    </AppButton>
                </form>
            </div>
        </section>
    </PublicLayout>
</template>
