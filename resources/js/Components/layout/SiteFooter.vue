<script setup>
import { usePage } from '@inertiajs/vue3';
import Link from '@/Components/ui/LocaleLink.vue';
import { computed } from 'vue';
import { useTrans } from '@/composables/useTrans';
import BrandLogo from '../ui/BrandLogo.vue';
import BrandStripes from '../ui/BrandStripes.vue';
import Icon from '../ui/Icon.vue';

const page = usePage();
const { t } = useTrans();

const company = computed(() => page.props.company ?? {});
const contact = computed(() => page.props.contact ?? {});
const social = computed(() => page.props.social ?? {});
const bcl = computed(() => page.props.bcl ?? {});
const solutions = computed(() => page.props.navigation?.solutions ?? []);
const year = new Date().getFullYear();

const quickLinks = computed(() => [
    { label: t('About Us'), href: '/about-us' },
    { label: t('Event Consultancy'), href: '/event-consultancy' },
    { label: t('Our Portfolio'), href: '/portfolio' },
    { label: t('Upcoming Events'), href: '/events' },
    { label: t('Media Centre'), href: '/media-centre' },
    { label: t('Partner Network'), href: '/partner-network' },
    { label: t('Become a Partner'), href: '/become-a-partner' },
    { label: t('Get a Proposal'), href: '/get-a-proposal' },
    { label: t('Contact Us'), href: '/contact-us' },
]);

const socialLabels = { facebook: 'Facebook', instagram: 'Instagram', linkedin: 'LinkedIn', tiktok: 'TikTok', youtube: 'YouTube', x: 'X' };
const telHref = (phone) => `tel:${String(phone).replace(/[^\d+]/g, '')}`;
</script>

<template>
    <footer class="relative isolate overflow-hidden bg-ink-950 text-ink-200" aria-labelledby="footer-heading">
        <h2 id="footer-heading" class="sr-only">{{ t('Footer') }}</h2>
        <svg class="block h-2 w-full" viewBox="0 0 1000 8" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 0h420l-6 8H0z" fill="#FF2B83" />
            <path d="M432 0h28l-6 8h-28z" fill="#FF2B83" fill-opacity="0.5" />
        </svg>
        <BrandStripes variant="corner" class="pointer-events-none absolute right-0 bottom-0 -z-10 h-40 w-72 opacity-60 sm:h-56 sm:w-[26rem]" />
        <div class="container-site grid gap-12 py-16 lg:grid-cols-12 lg:gap-8 lg:py-20">
            <!-- Company -->
            <div class="lg:col-span-4">
                <BrandLogo size="lg" />
                <p class="mt-6 max-w-sm leading-relaxed">{{ company.description }}</p>
                <p class="mt-6 font-display text-sm font-semibold tracking-[0.2em] text-pink-400 uppercase">
                    {{ company.philosophy }}
                </p>
                <ul v-if="Object.keys(social).length" class="mt-8 flex flex-wrap gap-3" :aria-label="t('Social media')">
                    <li v-for="(url, network) in social" :key="network">
                        <a
                            :href="url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="flex size-10 items-center justify-center rounded-full border border-white/15 text-white transition hover:border-pink-400 hover:text-pink-400"
                        >
                            <Icon :name="network" class="size-4" />
                            <span class="sr-only">{{ socialLabels[network] ?? network }}</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Quick links -->
            <nav class="lg:col-span-2" :aria-label="t('Quick Links')">
                <h3 class="text-sm font-semibold tracking-widest text-white uppercase">{{ t('Quick Links') }}</h3>
                <ul class="mt-5 space-y-3">
                    <li v-for="link in quickLinks" :key="link.href">
                        <Link :href="link.href" class="transition hover:text-pink-400">{{ link.label }}</Link>
                    </li>
                    <li v-if="bcl.participant_access">
                        <a :href="bcl.participant_access" target="_blank" rel="noopener noreferrer" class="transition hover:text-pink-400">
                            {{ t('Participant Access') }}<span class="sr-only"> ({{ t('opens in a new tab') }})</span>
                        </a>
                    </li>
                    <li v-if="bcl.certificate">
                        <a :href="bcl.certificate" target="_blank" rel="noopener noreferrer" class="transition hover:text-pink-400">
                            {{ t('Certificates') }}<span class="sr-only"> ({{ t('opens in a new tab') }})</span>
                        </a>
                    </li>
                </ul>
            </nav>

            <!-- Divisions -->
            <nav class="lg:col-span-3" :aria-label="t('Business Divisions')">
                <h3 class="text-sm font-semibold tracking-widest text-white uppercase">{{ t('Business Divisions') }}</h3>
                <ul class="mt-5 space-y-3">
                    <li v-for="item in solutions" :key="item.slug">
                        <Link :href="item.href" class="transition hover:text-pink-400">{{ item.name }}</Link>
                    </li>
                </ul>
            </nav>

            <!-- Contact -->
            <div class="lg:col-span-3">
                <h3 class="text-sm font-semibold tracking-widest text-white uppercase">{{ t('Contact') }}</h3>
                <address class="mt-5 space-y-4 not-italic">
                    <p v-if="contact.address" class="flex gap-3">
                        <Icon name="map-pin" class="mt-0.5 size-5 shrink-0 text-pink-400" />
                        <span class="whitespace-pre-line">{{ contact.address }}</span>
                    </p>
                    <p v-if="contact.phone" class="flex gap-3">
                        <Icon name="phone" class="mt-0.5 size-5 shrink-0 text-pink-400" />
                        <a :href="telHref(contact.phone)" class="transition hover:text-pink-400">{{ contact.phone }}</a>
                    </p>
                    <p v-if="contact.email" class="flex gap-3">
                        <Icon name="mail" class="mt-0.5 size-5 shrink-0 text-pink-400" />
                        <a :href="`mailto:${contact.email}`" class="break-all transition hover:text-pink-400">{{ contact.email }}</a>
                    </p>
                    <p v-if="contact.whatsapp_url" class="flex gap-3">
                        <Icon name="whatsapp" class="mt-0.5 size-5 shrink-0 text-pink-400" />
                        <a :href="contact.whatsapp_url" target="_blank" rel="noopener noreferrer" class="transition hover:text-pink-400">
                            {{ t('Chat on WhatsApp') }}
                        </a>
                    </p>
                    <p v-if="contact.business_hours" class="flex gap-3">
                        <Icon name="clock" class="mt-0.5 size-5 shrink-0 text-pink-400" />
                        <span>{{ contact.business_hours }}</span>
                    </p>
                    <p v-if="!contact.address && !contact.phone && !contact.email">
                        <Link href="/contact-us" class="text-pink-400 hover:text-pink-300">{{ t('Get in touch') }}</Link>
                    </p>
                </address>
            </div>
        </div>

        <div class="border-t border-white/10">
            <div class="container-site flex flex-col gap-4 py-6 text-sm sm:flex-row sm:items-center sm:justify-between">
                <p>
                    © {{ year }} {{ company.legal_name || 'Mega Inspire Enterprise'
                    }}<template v-if="company.registration_no"> ({{ company.registration_no }})</template>. {{ t('All rights reserved.') }}
                </p>
                <p class="font-display text-xs font-semibold tracking-[0.3em] text-white uppercase italic">
                    {{ t('Inspiring People, Creating Impact.') }}
                </p>
                <ul class="flex gap-6">
                    <li>
                        <Link href="/privacy-policy" class="transition hover:text-pink-400">{{ t('Privacy Policy') }}</Link>
                    </li>
                    <li>
                        <Link href="/terms-and-conditions" class="transition hover:text-pink-400">{{ t('Terms & Conditions') }}</Link>
                    </li>
                </ul>
            </div>
        </div>
    </footer>
</template>
