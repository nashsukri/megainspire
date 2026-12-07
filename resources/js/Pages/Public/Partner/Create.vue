<script setup>
import { useForm } from '@inertiajs/vue3';
import Link from '@/Components/ui/LocaleLink.vue';
import { computed, nextTick, reactive, ref } from 'vue';
import ErrorSummary from '@/Components/form/ErrorSummary.vue';
import FileListInput from '@/Components/form/FileListInput.vue';
import FormField from '@/Components/form/FormField.vue';
import Honeypot from '@/Components/form/Honeypot.vue';
import PageHeader from '@/Components/layout/PageHeader.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import Icon from '@/Components/ui/Icon.vue';
import { useTrans } from '@/composables/useTrans';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { useLocalePath } from '@/composables/useLocalePath';

const props = defineProps({
    categories: { type: Array, required: true },
    applicantTypes: { type: Array, required: true },
    states: { type: Array, required: true },
    formToken: { type: String, required: true },
    maxUploadMb: { type: Number, default: 10 },
    maxTotalMb: { type: Number, default: 25 },
    maxFiles: { type: Number, default: 5 },
    allowedTypes: { type: Array, default: () => [] },
});

const { t } = useTrans();
const { lp } = useLocalePath();

const form = useForm({
    applicant_type: 'company',
    name: '',
    ssm_registration_no: '',
    contact_person: '',
    email: '',
    phone: '',
    website: '',
    address: '',
    state: '',
    district: '',
    postcode: '',
    categories: [],
    coverage_areas: [],
    company_profile: '',
    company_profile_files: [],
    portfolio_files: [],
    rate_card_files: [],
    supporting_files: [],
    terms_consent: false,
    privacy_consent: false,
    public_listing_consent: false,
    marketing_consent: false,
    company_website: '',
    form_token: props.formToken,
});

const isCompany = computed(() => form.applicant_type === 'company');

const allStates = computed(() => form.coverage_areas.length === props.states.length);
const toggleAllStates = () => {
    form.coverage_areas = allStates.value ? [] : props.states.map((s) => s.value);
};

const documentFields = computed(() => [
    { key: 'company_profile_files', label: t('Company Profile'), hint: t('Company profile, brochure or capability statement.') },
    { key: 'portfolio_files', label: t('Portfolio'), hint: t('Photos or documents showing past work you delivered.') },
    { key: 'rate_card_files', label: t('Rate Card'), hint: t('Indicative prices or packages. Kept confidential.') },
    { key: 'supporting_files', label: t('Supporting Documents'), hint: t('e.g. SSM certificate, licences, insurance or certifications.') },
]);
const fileErrors = reactive({});
const totalBytes = computed(() => documentFields.value.reduce((sum, f) => sum + form[f.key].reduce((s, file) => s + file.size, 0), 0));
const overTotal = computed(() => totalBytes.value > props.maxTotalMb * 1048576);

const summary = ref(null);
const fieldIds = { applicant_type: 'applicant_type-company', categories: 'categories-fieldset', coverage_areas: 'coverage-fieldset' };

const submit = () => {
    if (overTotal.value) return;
    form.post(lp('/become-a-partner'), {
        preserveScroll: true,
        forceFormData: true,
        onError: async () => {
            await nextTick();
            summary.value?.focus();
        },
    });
};

const firstError = (key) => form.errors[key] ?? Object.entries(form.errors).find(([k]) => k.startsWith(`${key}.`))?.[1] ?? null;

const benefits = computed(() => [
    { icon: 'target', text: t('Be considered for corporate, government and community projects coordinated by Mega Inspire.') },
    { icon: 'users', text: t('Work with an experienced consultancy team that handles client communication and coordination.') },
    { icon: 'shield', text: t('Your documents are stored privately and reviewed only by authorised staff.') },
]);
const steps = computed(() => [
    t('We review your application and documents.'),
    t('We may contact you to verify your details.'),
    t('You receive our decision by email.'),
]);
</script>

<template>
    <PublicLayout>
        <PageHeader
            :eyebrow="t('Partner Network')"
            :title="t('Become a Mega Inspire Partner')"
            :intro="t('Register your services to be considered for events, entertainment and education programmes we coordinate across Malaysia.')"
            :breadcrumbs="[{ label: t('Become a Partner') }]"
        />

        <section class="container-site grid gap-12 py-14 sm:py-20 lg:grid-cols-12">
            <form class="relative space-y-12 lg:col-span-8" novalidate @submit.prevent="submit">
                <ErrorSummary ref="summary" :errors="form.errors" :field-ids="fieldIds" />
                <Honeypot v-model="form.company_website" />

                <!-- 1. Applicant -->
                <fieldset>
                    <legend class="font-display text-2xl font-bold text-navy-900">1. {{ t('Applicant details') }}</legend>

                    <fieldset class="mt-6">
                        <legend class="mb-3 text-sm font-semibold text-navy-900">
                            {{ t('I am applying as') }} <span class="text-red-700" aria-hidden="true">*</span>
                        </legend>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label
                                v-for="type in applicantTypes"
                                :key="type.value"
                                :class="[
                                    'flex cursor-pointer items-center gap-3 rounded-2xl border p-4 transition has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-gold-500',
                                    form.applicant_type === type.value ? 'border-gold-500 bg-gold-100/60' : 'border-navy-900/15 hover:border-navy-900/40',
                                ]"
                            >
                                <input :id="`applicant_type-${type.value}`" v-model="form.applicant_type" type="radio" name="applicant_type" :value="type.value" class="sr-only" />
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-navy-900 text-gold-400">
                                    <Icon :name="type.value === 'company' ? 'store' : 'user'" class="size-5" />
                                </span>
                                <span class="font-semibold text-navy-900">{{ type.label }}</span>
                                <Icon v-if="form.applicant_type === type.value" name="check-circle" class="ml-auto size-5 text-gold-700" />
                            </label>
                        </div>
                    </fieldset>

                    <div class="mt-6 grid gap-6 sm:grid-cols-2">
                        <FormField id="name" :label="isCompany ? t('Company Name') : t('Full Name')" :error="form.errors.name" required v-slot="f">
                            <input :id="f.id" v-model="form.name" type="text" class="form-control" :autocomplete="isCompany ? 'organization' : 'name'" maxlength="200" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                        </FormField>
                        <FormField
                            id="ssm_registration_no"
                            :label="t('SSM Registration Number')"
                            :error="form.errors.ssm_registration_no"
                            :hint="isCompany ? t('As shown on your SSM certificate.') : t('If you are registered with SSM.')"
                            :required="isCompany"
                            v-slot="f"
                        >
                            <input :id="f.id" v-model="form.ssm_registration_no" type="text" class="form-control uppercase" maxlength="40" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                        </FormField>
                        <FormField id="contact_person" :label="t('Contact Person')" :error="form.errors.contact_person" required v-slot="f">
                            <input :id="f.id" v-model="form.contact_person" type="text" class="form-control" autocomplete="name" maxlength="150" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                        </FormField>
                        <FormField id="email" :label="t('Email Address')" :error="form.errors.email" required v-slot="f">
                            <input :id="f.id" v-model="form.email" type="email" class="form-control" autocomplete="email" maxlength="190" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                        </FormField>
                        <FormField id="phone" :label="t('Phone Number')" :error="form.errors.phone" :hint="t('e.g. +60 12-345 6789')" required v-slot="f">
                            <input :id="f.id" v-model="form.phone" type="tel" class="form-control" autocomplete="tel" inputmode="tel" maxlength="20" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                        </FormField>
                        <FormField id="website" :label="t('Website or social media page')" :error="form.errors.website" v-slot="f">
                            <input :id="f.id" v-model="form.website" type="url" class="form-control" autocomplete="url" maxlength="255" placeholder="https://" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                        </FormField>
                    </div>
                </fieldset>

                <!-- 2. Address -->
                <fieldset>
                    <legend class="font-display text-2xl font-bold text-navy-900">2. {{ t('Business address') }}</legend>
                    <div class="mt-6 grid gap-6 sm:grid-cols-6">
                        <FormField id="address" :label="t('Business Address')" :error="form.errors.address" required v-slot="f" class="sm:col-span-6">
                            <textarea :id="f.id" v-model="form.address" rows="3" class="form-control" autocomplete="street-address" maxlength="500" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                        </FormField>
                        <FormField id="state" :label="t('State')" :error="form.errors.state" required v-slot="f" class="sm:col-span-2">
                            <select :id="f.id" v-model="form.state" class="form-control" :aria-invalid="f.invalid" :aria-describedby="f.describedby">
                                <option value="">{{ t('Select a state') }}</option>
                                <option v-for="state in states" :key="state.value" :value="state.value">{{ state.label }}</option>
                            </select>
                        </FormField>
                        <FormField id="district" :label="t('District')" :error="form.errors.district" required v-slot="f" class="sm:col-span-2">
                            <input :id="f.id" v-model="form.district" type="text" class="form-control" autocomplete="address-level2" maxlength="100" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                        </FormField>
                        <FormField id="postcode" :label="t('Postcode')" :error="form.errors.postcode" v-slot="f" class="sm:col-span-2">
                            <input :id="f.id" v-model="form.postcode" type="text" inputmode="numeric" pattern="[0-9]{5}" maxlength="5" class="form-control" autocomplete="postal-code" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                        </FormField>
                    </div>
                </fieldset>

                <!-- 3. Services & coverage -->
                <fieldset>
                    <legend class="font-display text-2xl font-bold text-navy-900">3. {{ t('Services & coverage') }}</legend>

                    <fieldset id="categories-fieldset" tabindex="-1" class="mt-6" :aria-describedby="firstError('categories') ? 'categories-error' : undefined">
                        <legend class="mb-3 text-sm font-semibold text-navy-900">
                            {{ t('Service Categories') }} <span class="text-red-700" aria-hidden="true">*</span>
                            <span class="ml-1 font-normal text-slate-text">— {{ t('choose all that apply') }}</span>
                        </legend>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label
                                v-for="category in categories"
                                :key="category.id"
                                :class="[
                                    'flex cursor-pointer items-start gap-3 rounded-2xl border p-4 transition has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-gold-500',
                                    form.categories.includes(category.id) ? 'border-gold-500 bg-gold-100/60' : 'border-navy-900/15 hover:border-navy-900/40',
                                ]"
                            >
                                <input v-model="form.categories" type="checkbox" :value="category.id" class="mt-0.5 size-5 shrink-0 accent-navy-900" />
                                <span>
                                    <span class="block font-semibold text-navy-900">{{ category.name }}</span>
                                    <span v-if="category.description" class="mt-0.5 block text-sm text-slate-text">{{ category.description }}</span>
                                </span>
                            </label>
                        </div>
                        <p v-if="firstError('categories')" id="categories-error" class="mt-2 text-sm font-medium text-red-700" role="alert">{{ firstError('categories') }}</p>
                    </fieldset>

                    <fieldset id="coverage-fieldset" tabindex="-1" class="mt-8" :aria-describedby="firstError('coverage_areas') ? 'coverage-error' : undefined">
                        <legend class="mb-3 text-sm font-semibold text-navy-900">
                            {{ t('Coverage Areas') }} <span class="text-red-700" aria-hidden="true">*</span>
                            <span class="ml-1 font-normal text-slate-text">— {{ t('states where you can deliver services') }}</span>
                        </legend>
                        <button type="button" class="mb-3 text-sm font-semibold text-navy-900 underline" :aria-pressed="allStates" @click="toggleAllStates">
                            {{ allStates ? t('Clear all states') : t('Select all of Malaysia') }}
                        </button>
                        <div class="grid grid-cols-2 gap-x-4 gap-y-2 sm:grid-cols-3">
                            <label v-for="state in states" :key="state.value" class="flex items-center gap-2 text-sm text-charcoal">
                                <input v-model="form.coverage_areas" type="checkbox" :value="state.value" class="size-4 shrink-0 accent-navy-900" />
                                {{ state.label }}
                            </label>
                        </div>
                        <p v-if="firstError('coverage_areas')" id="coverage-error" class="mt-2 text-sm font-medium text-red-700" role="alert">{{ firstError('coverage_areas') }}</p>
                    </fieldset>

                    <FormField
                        id="company_profile"
                        :label="t('About your services')"
                        :error="form.errors.company_profile"
                        :hint="t('Briefly describe what you offer, your experience and capacity.')"
                        v-slot="f"
                        class="mt-8"
                    >
                        <textarea :id="f.id" v-model="form.company_profile" rows="5" maxlength="5000" class="form-control" :aria-invalid="f.invalid" :aria-describedby="f.describedby" />
                    </FormField>
                </fieldset>

                <!-- 4. Documents -->
                <fieldset>
                    <legend class="font-display text-2xl font-bold text-navy-900">4. {{ t('Documents') }}</legend>
                    <p class="mt-2 text-sm text-slate-text">
                        {{ t(':types — up to :count files each, max :size MB per file and :total MB in total.', { types: allowedTypes.join(', ').toUpperCase(), count: maxFiles, size: maxUploadMb, total: maxTotalMb }) }}
                    </p>
                    <div class="mt-6 grid gap-6 sm:grid-cols-2">
                        <FormField
                            v-for="doc in documentFields"
                            :id="doc.key"
                            :key="doc.key"
                            :label="doc.label"
                            :hint="doc.hint"
                            :error="fileErrors[doc.key] || firstError(doc.key)"
                            v-slot="f"
                        >
                            <FileListInput
                                :id="f.id"
                                v-model="form[doc.key]"
                                :accept="allowedTypes"
                                :max-files="maxFiles"
                                :max-mb="maxUploadMb"
                                :describedby="f.describedby"
                                :invalid="f.invalid"
                                @error="fileErrors[doc.key] = $event"
                            />
                        </FormField>
                    </div>
                    <p v-if="overTotal" class="mt-4 text-sm font-medium text-red-700" role="alert">
                        {{ t('Your files exceed the :size MB limit for one application. Please upload fewer or smaller files.', { size: maxTotalMb }) }}
                    </p>
                    <progress v-if="form.progress" :value="form.progress.percentage" max="100" class="mt-4 w-full accent-gold-500">{{ form.progress.percentage }}%</progress>
                </fieldset>

                <!-- 5. Consent -->
                <fieldset class="space-y-4 rounded-3xl border border-navy-900/10 p-6">
                    <legend class="px-2 font-display text-lg font-bold text-navy-900">5. {{ t('Terms, privacy & consent') }}</legend>
                    <div v-for="consent in ['terms_consent', 'privacy_consent']" :key="consent">
                        <label class="flex items-start gap-3">
                            <input
                                :id="consent"
                                v-model="form[consent]"
                                type="checkbox"
                                class="mt-1 size-5 shrink-0 accent-navy-900"
                                :aria-invalid="form.errors[consent] ? 'true' : undefined"
                                :aria-describedby="form.errors[consent] ? `${consent}-error` : undefined"
                            />
                            <span v-if="consent === 'terms_consent'" class="text-sm leading-relaxed text-charcoal">
                                {{ t('I agree to the') }}
                                <Link href="/terms-and-conditions" class="font-semibold text-navy-900 underline" target="_blank">{{ t('Terms & Conditions') }}</Link>
                                {{ t('and confirm that the information provided is accurate.') }}
                                <span class="text-red-700" aria-hidden="true">*</span>
                            </span>
                            <span v-else class="text-sm leading-relaxed text-charcoal">
                                {{ t('I agree to the') }}
                                <Link href="/privacy-policy" class="font-semibold text-navy-900 underline" target="_blank">{{ t('Privacy Policy') }}</Link>
                                {{ t('and consent to Mega Inspire processing my data to review this application and to contact me about suitable projects.') }}
                                <span class="text-red-700" aria-hidden="true">*</span>
                            </span>
                        </label>
                        <p v-if="form.errors[consent]" :id="`${consent}-error`" class="mt-2 text-sm font-medium text-red-700" role="alert">{{ form.errors[consent] }}</p>
                    </div>
                    <label class="flex items-start gap-3">
                        <input id="public_listing_consent" v-model="form.public_listing_consent" type="checkbox" class="mt-1 size-5 shrink-0 accent-navy-900" />
                        <span class="text-sm leading-relaxed text-charcoal">
                            {{ t('If approved, Mega Inspire may show my business name, service categories and coverage areas in the public Partner Network (optional). Contact details and documents are never published.') }}
                        </span>
                    </label>
                    <label class="flex items-start gap-3">
                        <input v-model="form.marketing_consent" type="checkbox" class="mt-1 size-5 shrink-0 accent-navy-900" />
                        <span class="text-sm leading-relaxed text-charcoal">{{ t('Keep me informed about upcoming events and programmes (optional). You can unsubscribe at any time.') }}</span>
                    </label>
                </fieldset>

                <p v-if="form.errors.form_token || form.errors.company_website" class="rounded-xl bg-red-50 p-4 text-sm text-red-800" role="alert">
                    {{ form.errors.form_token || t('Your submission could not be accepted. Please try again.') }}
                </p>

                <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                    <AppButton type="submit" size="lg" :disabled="form.processing || overTotal" icon="arrow-right">
                        {{ form.processing ? t('Submitting…') : t('Submit Application') }}
                    </AppButton>
                    <p class="text-sm text-slate-text">{{ t('Fields marked * are required.') }}</p>
                </div>
            </form>

            <aside class="lg:col-span-4">
                <div class="space-y-6 lg:sticky lg:top-36">
                    <div class="rounded-3xl bg-navy-900 p-8 text-white">
                        <h2 class="text-xl font-bold">{{ t('Why partner with us') }}</h2>
                        <ul class="mt-6 space-y-5">
                            <li v-for="(item, i) in benefits" :key="i" class="flex gap-4">
                                <Icon :name="item.icon" class="mt-0.5 size-5 shrink-0 text-gold-400" />
                                <span class="text-navy-200">{{ item.text }}</span>
                            </li>
                        </ul>
                    </div>
                    <div class="rounded-3xl bg-mist p-8">
                        <h2 class="text-lg font-bold text-navy-900">{{ t('What happens next') }}</h2>
                        <ol class="mt-5 space-y-4">
                            <li v-for="(step, i) in steps" :key="i" class="flex gap-3 text-sm text-slate-text">
                                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-navy-900 text-xs font-bold text-gold-400">{{ i + 1 }}</span>
                                <span class="pt-1">{{ step }}</span>
                            </li>
                        </ol>
                        <p class="mt-5 text-xs text-slate-text">{{ t('Registration does not guarantee approval or a minimum volume of work.') }}</p>
                    </div>
                </div>
            </aside>
        </section>
    </PublicLayout>
</template>
