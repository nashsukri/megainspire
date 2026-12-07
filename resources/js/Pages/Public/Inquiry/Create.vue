<script setup>
import { useForm, usePage } from '@inertiajs/vue3';
import Link from '@/Components/ui/LocaleLink.vue';
import { computed, nextTick, ref, watch } from 'vue';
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
    divisions: { type: Array, required: true },
    digitalServices: { type: Array, default: () => [] },
    budgetRanges: { type: Array, default: () => [] },
    defaults: { type: Object, default: () => ({}) },
    consultationUrl: { type: String, default: null },
    formToken: { type: String, required: true },
    maxUploadMb: { type: Number, default: 10 },
    allowedTypes: { type: Array, default: () => [] },
});

const { t } = useTrans();
const { lp } = useLocalePath();
const page = usePage();
const contact = computed(() => page.props.contact ?? {});

const form = useForm({
    full_name: '',
    company_name: '',
    email: '',
    phone: '',
    business_division: props.defaults.business_division ?? '',
    service_id: '',
    includes_digital_solutions: false,
    event_name: '',
    proposed_date: '',
    proposed_location: '',
    estimated_participants: '',
    budget_range: '',
    additional_requirements: props.defaults.is_consultation ? t('I would like to book a consultation.') + '\n' : '',
    attachment: null,
    privacy_consent: false,
    marketing_consent: false,
    company_website: '',
    form_token: props.formToken,
});

const selectedDivision = computed(() => props.divisions.find((d) => d.slug === form.business_division));

// Reset an incompatible service when the division changes.
watch(
    () => form.business_division,
    () => {
        const allowed = [...(selectedDivision.value?.services ?? []), ...props.digitalServices].map((s) => String(s.id));
        if (form.service_id && !allowed.includes(String(form.service_id))) form.service_id = '';
    },
);

const fileInput = ref(null);
const fileError = ref(null);
const onFileChange = (event) => {
    const file = event.target.files?.[0] ?? null;
    fileError.value = null;
    if (file && file.size > props.maxUploadMb * 1024 * 1024) {
        fileError.value = t('The file must not be larger than :size MB.', { size: props.maxUploadMb });
        event.target.value = '';
        form.attachment = null;
        return;
    }
    form.attachment = file;
};
const clearFile = () => {
    form.attachment = null;
    if (fileInput.value) fileInput.value.value = '';
};

const today = new Date().toISOString().slice(0, 10);
const summary = ref(null);
const fieldIds = { privacy_consent: 'privacy_consent', business_division: 'division-events' };

const submit = () => {
    form.post(lp('/get-a-proposal'), {
        preserveScroll: true,
        forceFormData: true,
        onError: async () => {
            await nextTick();
            summary.value?.focus();
        },
    });
};

const steps = computed(() => [
    t('We review your requirements within one business day.'),
    t('A consultant contacts you to clarify objectives and budget.'),
    t('We source suitable providers from our partner network.'),
    t('You receive a tailored proposal and quotation.'),
]);
</script>

<template>
    <PublicLayout>
        <PageHeader
            :eyebrow="t('Get a Proposal')"
            :title="t('Tell us about your event or programme')"
            :intro="t('Share your requirements and our consultants will prepare a tailored proposal. No account needed.')"
            :breadcrumbs="[{ label: t('Get a Proposal') }]"
        />

        <section class="container-site grid gap-12 py-14 sm:py-20 lg:grid-cols-12">
            <form class="relative space-y-12 lg:col-span-8" novalidate @submit.prevent="submit">
                <ErrorSummary ref="summary" :errors="form.errors" :field-ids="fieldIds" />
                <Honeypot v-model="form.company_website" />

                <!-- 1. Contact details -->
                <fieldset>
                    <legend class="font-display text-2xl font-bold text-navy-900">1. {{ t('Your details') }}</legend>
                    <div class="mt-6 grid gap-6 sm:grid-cols-2">
                        <FormField id="full_name" :label="t('Full Name')" :error="form.errors.full_name" required v-slot="f">
                            <input :id="f.id" v-model="form.full_name" type="text" class="form-control" autocomplete="name" required maxlength="150" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                        </FormField>
                        <FormField id="company_name" :label="t('Company / Organisation')" :error="form.errors.company_name" v-slot="f">
                            <input :id="f.id" v-model="form.company_name" type="text" class="form-control" autocomplete="organization" maxlength="200" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                        </FormField>
                        <FormField id="email" :label="t('Email Address')" :error="form.errors.email" required v-slot="f">
                            <input :id="f.id" v-model="form.email" type="email" class="form-control" autocomplete="email" required maxlength="190" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                        </FormField>
                        <FormField id="phone" :label="t('Phone Number')" :error="form.errors.phone" :hint="t('e.g. +60 12-345 6789')" required v-slot="f">
                            <input :id="f.id" v-model="form.phone" type="tel" class="form-control" autocomplete="tel" inputmode="tel" required maxlength="20" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                        </FormField>
                    </div>
                </fieldset>

                <!-- 2. Requirements -->
                <fieldset>
                    <legend class="font-display text-2xl font-bold text-navy-900">2. {{ t('Your requirements') }}</legend>

                    <fieldset class="mt-6" :aria-describedby="form.errors.business_division ? 'division-error' : undefined">
                        <legend class="mb-3 text-sm font-semibold text-navy-900">
                            {{ t('Business Division') }} <span class="text-red-700" aria-hidden="true">*</span>
                        </legend>
                        <div class="grid gap-3 sm:grid-cols-3">
                            <label
                                v-for="division in divisions"
                                :key="division.slug"
                                :class="[
                                    'flex cursor-pointer items-center gap-3 rounded-2xl border p-4 transition has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-gold-500',
                                    form.business_division === division.slug ? 'border-gold-500 bg-gold-100/60' : 'border-navy-900/15 hover:border-navy-900/40',
                                ]"
                            >
                                <input :id="`division-${division.slug}`" v-model="form.business_division" type="radio" name="business_division" :value="division.slug" class="sr-only" required />
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-navy-900 text-gold-400">
                                    <Icon :name="division.icon" class="size-5" />
                                </span>
                                <span class="font-semibold text-navy-900">{{ division.name }}</span>
                                <Icon v-if="form.business_division === division.slug" name="check-circle" class="ml-auto size-5 text-gold-700" />
                            </label>
                        </div>
                        <p v-if="form.errors.business_division" id="division-error" class="mt-2 text-sm font-medium text-red-700" role="alert">
                            {{ form.errors.business_division }}
                        </p>
                    </fieldset>

                    <div class="mt-6 grid gap-6 sm:grid-cols-2">
                        <FormField id="service_id" :label="t('Service Required')" :error="form.errors.service_id" v-slot="f" class="sm:col-span-2">
                            <select :id="f.id" v-model="form.service_id" class="form-control" :aria-invalid="f.invalid" :aria-describedby="f.describedby">
                                <option value="">{{ selectedDivision ? t('Select a service') : t('Select a division first, or choose a digital service') }}</option>
                                <optgroup v-if="selectedDivision" :label="selectedDivision.name">
                                    <option v-for="service in selectedDivision.services" :key="service.id" :value="service.id">{{ service.name }}</option>
                                </optgroup>
                                <optgroup v-if="digitalServices.length" :label="t('Digital Event Solutions')">
                                    <option v-for="service in digitalServices" :key="service.id" :value="service.id">{{ service.name }}</option>
                                </optgroup>
                            </select>
                        </FormField>

                        <label class="flex items-start gap-3 rounded-2xl bg-mist p-4 sm:col-span-2">
                            <input v-model="form.includes_digital_solutions" type="checkbox" class="mt-1 size-5 rounded border-navy-900/30 accent-navy-900" />
                            <span>
                                <span class="block font-semibold text-navy-900">{{ t('I also need Digital Event Solutions') }}</span>
                                <span class="block text-sm text-slate-text">{{ t('Online registration, ticketing, payments, QR check-in, e-certificates or reporting via BCL.my.') }}</span>
                            </span>
                        </label>

                        <FormField id="event_name" :label="t('Event / Programme Name')" :error="form.errors.event_name" v-slot="f" class="sm:col-span-2">
                            <input :id="f.id" v-model="form.event_name" type="text" class="form-control" maxlength="200" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                        </FormField>
                        <FormField id="proposed_date" :label="t('Proposed Event Date')" :error="form.errors.proposed_date" v-slot="f">
                            <input :id="f.id" v-model="form.proposed_date" type="date" :min="today" class="form-control" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                        </FormField>
                        <FormField id="proposed_location" :label="t('Proposed Location')" :error="form.errors.proposed_location" :hint="t('City, state or venue')" v-slot="f">
                            <input :id="f.id" v-model="form.proposed_location" type="text" class="form-control" maxlength="200" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                        </FormField>
                        <FormField id="estimated_participants" :label="t('Estimated Participants')" :error="form.errors.estimated_participants" v-slot="f">
                            <input :id="f.id" v-model="form.estimated_participants" type="number" min="1" step="1" inputmode="numeric" class="form-control" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                        </FormField>
                        <FormField id="budget_range" :label="t('Estimated Budget')" :error="form.errors.budget_range" v-slot="f">
                            <select :id="f.id" v-model="form.budget_range" class="form-control" :aria-invalid="f.invalid" :aria-describedby="f.describedby">
                                <option value="">{{ t('Select a range') }}</option>
                                <option v-for="range in budgetRanges" :key="range.value" :value="range.value">{{ range.label }}</option>
                            </select>
                        </FormField>
                        <FormField id="additional_requirements" :label="t('Additional Requirements')" :error="form.errors.additional_requirements" :hint="t('Objectives, audience, programme ideas, special requirements…')" v-slot="f" class="sm:col-span-2">
                            <textarea :id="f.id" v-model="form.additional_requirements" rows="6" maxlength="5000" class="form-control" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                        </FormField>

                        <FormField
                            id="attachment"
                            :label="t('File Attachment')"
                            :error="form.errors.attachment || fileError"
                            :hint="t('Brief, RFQ or reference document. :types — max :size MB.', { types: allowedTypes.join(', ').toUpperCase(), size: maxUploadMb })"
                            v-slot="f"
                            class="sm:col-span-2"
                        >
                            <div class="flex flex-wrap items-center gap-3">
                                <input
                                    :id="f.id"
                                    ref="fileInput"
                                    type="file"
                                    :accept="allowedTypes.map((x) => '.' + x).join(',')"
                                    class="block w-full text-sm text-slate-text file:mr-4 file:rounded-full file:border-0 file:bg-navy-900 file:px-5 file:py-2.5 file:font-semibold file:text-white hover:file:bg-navy-800 sm:w-auto"
                                    :aria-invalid="f.invalid"
                                    :aria-describedby="f.describedby"
                                    @change="onFileChange"
                                />
                                <button v-if="form.attachment" type="button" class="text-sm font-semibold text-navy-900 underline" @click="clearFile">
                                    {{ t('Remove file') }}
                                </button>
                            </div>
                            <progress v-if="form.progress" :value="form.progress.percentage" max="100" class="mt-3 w-full accent-gold-500">
                                {{ form.progress.percentage }}%
                            </progress>
                        </FormField>
                    </div>
                </fieldset>

                <!-- 3. Consent -->
                <fieldset class="space-y-4 rounded-3xl border border-navy-900/10 p-6">
                    <legend class="px-2 font-display text-lg font-bold text-navy-900">3. {{ t('Privacy & consent') }}</legend>
                    <div>
                        <label class="flex items-start gap-3">
                            <input
                                id="privacy_consent"
                                v-model="form.privacy_consent"
                                type="checkbox"
                                required
                                class="mt-1 size-5 shrink-0 accent-navy-900"
                                :aria-invalid="form.errors.privacy_consent ? 'true' : undefined"
                                :aria-describedby="form.errors.privacy_consent ? 'privacy_consent-error' : undefined"
                            />
                            <span class="text-sm leading-relaxed text-charcoal">
                                {{ t('I agree to the') }}
                                <Link href="/privacy-policy" class="font-semibold text-navy-900 underline" target="_blank">{{ t('Privacy Policy') }}</Link>
                                {{ t('and consent to Mega Inspire processing my personal data to respond to this inquiry, including sharing relevant details with service providers engaged for my event.') }}
                                <span class="text-red-700" aria-hidden="true">*</span>
                            </span>
                        </label>
                        <p v-if="form.errors.privacy_consent" id="privacy_consent-error" class="mt-2 text-sm font-medium text-red-700" role="alert">
                            {{ form.errors.privacy_consent }}
                        </p>
                    </div>
                    <label class="flex items-start gap-3">
                        <input v-model="form.marketing_consent" type="checkbox" class="mt-1 size-5 shrink-0 accent-navy-900" />
                        <span class="text-sm leading-relaxed text-charcoal">{{ t('Keep me informed about upcoming events and programmes (optional). You can unsubscribe at any time.') }}</span>
                    </label>
                </fieldset>

                <p v-if="form.errors.form_token || form.errors.company_website" class="rounded-xl bg-red-50 p-4 text-sm text-red-800" role="alert">
                    {{ form.errors.form_token || t('Your submission could not be accepted. Please try again.') }}
                </p>

                <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                    <AppButton type="submit" size="lg" :disabled="form.processing" icon="arrow-right">
                        {{ form.processing ? t('Submitting…') : t('Submit Inquiry') }}
                    </AppButton>
                    <p class="text-sm text-slate-text">{{ t('Fields marked * are required.') }}</p>
                </div>
            </form>

            <aside class="lg:col-span-4">
                <div class="space-y-6 lg:sticky lg:top-36">
                    <div class="rounded-3xl bg-navy-900 p-8 text-white">
                        <h2 class="text-xl font-bold">{{ t('What happens next') }}</h2>
                        <ol class="mt-6 space-y-5">
                            <li v-for="(step, i) in steps" :key="i" class="flex gap-4">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-full border border-gold-400 text-sm font-bold text-gold-400">{{ i + 1 }}</span>
                                <span class="text-navy-200">{{ step }}</span>
                            </li>
                        </ol>
                    </div>
                    <div v-if="consultationUrl" class="rounded-3xl bg-gold-100 p-8">
                        <h2 class="text-lg font-bold text-navy-900">{{ t('Prefer to talk first?') }}</h2>
                        <p class="mt-2 text-sm text-slate-text">{{ t('Book a consultation slot directly.') }}</p>
                        <AppButton :href="consultationUrl" variant="dark" size="sm" icon="arrow-up-right" class="mt-5">{{ t('Book a Consultation') }}</AppButton>
                    </div>
                    <div v-if="contact.whatsapp_url || contact.phone" class="rounded-3xl bg-mist p-8">
                        <h2 class="text-lg font-bold text-navy-900">{{ t('Need help with this form?') }}</h2>
                        <AppButton v-if="contact.whatsapp_url" :href="contact.whatsapp_url" variant="ghost" icon-left="whatsapp" class="mt-3">{{ t('Chat on WhatsApp') }}</AppButton>
                        <p v-if="contact.phone" class="mt-2 text-sm text-slate-text">{{ contact.phone }}</p>
                    </div>
                </div>
            </aside>
        </section>
    </PublicLayout>
</template>
