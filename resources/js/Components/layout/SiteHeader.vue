<script setup>
import { router, usePage } from '@inertiajs/vue3';
import { useLocalePath } from '@/composables/useLocalePath';
import Link from '@/Components/ui/LocaleLink.vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useTrans } from '@/composables/useTrans';
import AppButton from '../ui/AppButton.vue';
import BrandLogo from '../ui/BrandLogo.vue';
import Icon from '../ui/Icon.vue';
import LanguageSwitcher from './LanguageSwitcher.vue';

const page = usePage();
const { t } = useTrans();

const solutions = computed(() => page.props.navigation?.solutions ?? []);
const whatsapp = computed(() => page.props.contact?.whatsapp_url);
const { unlp } = useLocalePath();
// Compared with unprefixed navigation paths, so /ms/portfolio highlights 'Our Portfolio'.
const currentPath = computed(() => unlp(page.url.split('?')[0]));

const links = computed(() => [
    { label: t('Home'), href: '/' },
    { label: t('About Us'), href: '/about-us' },
    { label: t('Our Solutions'), href: '/solutions', children: solutions.value },
    { label: t('Event Consultancy'), href: '/event-consultancy' },
    { label: t('Our Portfolio'), href: '/portfolio' },
    { label: t('Upcoming Events'), href: '/events' },
    { label: t('Partner Network'), href: '/partner-network' },
    { label: t('Contact Us'), href: '/contact-us' },
]);

const isActive = (href) => (href === '/' ? currentPath.value === '/' : currentPath.value.startsWith(href));

// Desktop "Our Solutions" dropdown
const solutionsOpen = ref(false);
const solutionsRef = ref(null);
let closeTimer;
let hoverOpenedAt = 0;
const openSolutions = () => {
    clearTimeout(closeTimer);
    if (!solutionsOpen.value) hoverOpenedAt = Date.now();
    solutionsOpen.value = true;
};
// A mouse click fires right after the hover that opened the menu: keep it open instead of toggling it shut.
const toggleSolutions = () => {
    if (solutionsOpen.value && Date.now() - hoverOpenedAt < 500) return;
    solutionsOpen.value = !solutionsOpen.value;
};
const scheduleClose = () => {
    closeTimer = setTimeout(() => (solutionsOpen.value = false), 120);
};

// Mobile menu
const mobileOpen = ref(false);
const mobileSolutionsOpen = ref(false);
const menuButton = ref(null);

const scrolled = ref(false);
const onScroll = () => (scrolled.value = window.scrollY > 8);

const onKeydown = (e) => {
    if (e.key !== 'Escape') return;
    if (mobileOpen.value) {
        mobileOpen.value = false;
        menuButton.value?.focus();
    }
    solutionsOpen.value = false;
};
const onDocumentClick = (e) => {
    if (solutionsRef.value && !solutionsRef.value.contains(e.target)) solutionsOpen.value = false;
};

watch(mobileOpen, (open) => {
    document.documentElement.style.overflow = open ? 'hidden' : '';
});

let removeRouterListener;
onMounted(() => {
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    document.addEventListener('keydown', onKeydown);
    document.addEventListener('click', onDocumentClick);
    removeRouterListener = router.on('navigate', () => {
        mobileOpen.value = false;
        solutionsOpen.value = false;
    });
});
onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll);
    document.removeEventListener('keydown', onKeydown);
    document.removeEventListener('click', onDocumentClick);
    document.documentElement.style.overflow = '';
    removeRouterListener?.();
});
</script>

<template>
    <header class="sticky top-0 z-50">
        <!-- Utility bar -->
        <div class="hidden border-b border-white/10 bg-navy-950 text-sm text-navy-200 lg:block">
            <div class="container-header flex h-10 items-center justify-between">
                <p class="tracking-wide">{{ t('Your Integrated Event Solutions Partner') }}</p>
                <div class="flex items-center gap-6">
                    <Link href="/become-a-partner" class="hidden items-center gap-2 font-semibold text-gold-400 transition hover:text-gold-300 nav:inline-flex">
                        <Icon name="users" class="size-4" />
                        {{ t('Become a Partner') }}
                    </Link>
                    <a
                        v-if="whatsapp"
                        :href="whatsapp"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 transition hover:text-white"
                    >
                        <Icon name="whatsapp" class="size-4 text-[#25D366]" />
                        {{ t('WhatsApp Us') }}
                    </a>
                    <Link href="/client-login" class="inline-flex items-center gap-2 transition hover:text-white">
                        <Icon name="user" class="size-4" />
                        {{ t('Client Login') }}
                    </Link>
                    <LanguageSwitcher />
                </div>
            </div>
        </div>

        <!-- Main bar -->
        <div
            :class="[
                'bg-navy-900/95 backdrop-blur transition-shadow duration-300 supports-[backdrop-filter]:bg-navy-900/85',
                scrolled ? 'shadow-lg shadow-navy-950/30' : '',
            ]"
        >
            <div class="container-header flex h-[4.5rem] items-center justify-between gap-4 lg:h-20">
                <Link href="/" class="shrink-0 rounded-lg" :aria-label="t('Mega Inspire home')">
                    <BrandLogo />
                </Link>

                <nav class="hidden nav:block" :aria-label="t('Main navigation')">
                    <ul class="flex items-center">
                        <li
                            v-for="link in links"
                            :key="link.href"
                            :ref="link.children ? (el) => (solutionsRef = el) : undefined"
                            class="relative"
                            @mouseenter="link.children && openSolutions()"
                            @mouseleave="link.children && scheduleClose()"
                        >
                            <template v-if="link.children">
                                <button
                                    type="button"
                                    :class="[
                                        'inline-flex items-center gap-1 rounded-md px-2.5 py-2 text-[0.875rem] font-medium whitespace-nowrap transition',
                                        isActive(link.href) || solutionsOpen ? 'text-gold-400' : 'text-white/90 hover:text-white',
                                    ]"
                                    :aria-expanded="solutionsOpen"
                                    aria-controls="solutions-menu"
                                    @click="toggleSolutions"
                                >
                                    {{ link.label }}
                                    <Icon
                                        name="chevron-down"
                                        :class="['size-4 transition-transform', solutionsOpen ? 'rotate-180' : '']"
                                    />
                                </button>
                                <Transition
                                    enter-active-class="transition duration-200 ease-out"
                                    enter-from-class="opacity-0 translate-y-1"
                                    leave-active-class="transition duration-150 ease-in"
                                    leave-to-class="opacity-0 translate-y-1"
                                >
                                    <div
                                        v-show="solutionsOpen"
                                        id="solutions-menu"
                                        class="absolute top-full left-1/2 w-[34rem] -translate-x-1/2 pt-3"
                                    >
                                        <div class="overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-navy-900/5">
                                            <ul class="grid grid-cols-2 gap-1 p-3">
                                                <li v-for="item in link.children" :key="item.slug">
                                                    <Link
                                                        :href="item.href"
                                                        class="group flex gap-3 rounded-xl p-3 transition hover:bg-mist"
                                                    >
                                                        <span
                                                            class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-navy-900 text-gold-400"
                                                        >
                                                            <Icon :name="item.icon" class="size-5" />
                                                        </span>
                                                        <span>
                                                            <span class="block font-semibold text-navy-900 group-hover:text-gold-700">
                                                                {{ item.name }}
                                                            </span>
                                                            <span class="mt-0.5 block text-sm leading-snug text-slate-text">
                                                                {{ item.tagline }}
                                                            </span>
                                                        </span>
                                                    </Link>
                                                </li>
                                            </ul>
                                            <Link
                                                href="/solutions"
                                                class="flex items-center justify-between bg-mist px-6 py-3.5 text-sm font-semibold text-navy-900 transition hover:text-gold-700"
                                            >
                                                {{ t('View all solutions') }}
                                                <Icon name="arrow-right" class="size-4" />
                                            </Link>
                                        </div>
                                    </div>
                                </Transition>
                            </template>
                            <Link
                                v-else
                                :href="link.href"
                                :aria-current="isActive(link.href) ? 'page' : undefined"
                                :class="[
                                    'block rounded-md px-2.5 py-2 text-[0.875rem] font-medium whitespace-nowrap transition',
                                    isActive(link.href) ? 'text-gold-400' : 'text-white/90 hover:text-white',
                                ]"
                            >
                                {{ link.label }}
                            </Link>
                        </li>
                    </ul>
                </nav>

                <div class="flex items-center gap-3">
                    <!-- Visibility is set on wrappers: AppButton's own display class would override `hidden`. -->
                    <span class="hidden md:block nav:hidden">
                        <AppButton href="/become-a-partner" variant="outline-light" size="sm">{{ t('Become a Partner') }}</AppButton>
                    </span>
                    <span class="hidden sm:block">
                        <AppButton href="/get-a-proposal" size="sm">{{ t('Get a Proposal') }}</AppButton>
                    </span>
                    <button
                        ref="menuButton"
                        type="button"
                        class="-mr-2 inline-flex size-11 items-center justify-center rounded-lg text-white nav:hidden"
                        :aria-expanded="mobileOpen"
                        aria-controls="mobile-menu"
                        @click="mobileOpen = !mobileOpen"
                    >
                        <span class="sr-only">{{ mobileOpen ? t('Close menu') : t('Open menu') }}</span>
                        <Icon :name="mobileOpen ? 'close' : 'menu'" class="size-7" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile menu -->
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="opacity-0"
        >
            <div
                v-if="mobileOpen"
                id="mobile-menu"
                class="fixed inset-x-0 top-[4.5rem] bottom-0 overflow-y-auto bg-navy-950 nav:hidden lg:top-[7.5rem]"
            >
                <nav class="container-site py-6" :aria-label="t('Mobile navigation')">
                    <ul class="divide-y divide-white/10">
                        <li v-for="link in links" :key="link.href">
                            <template v-if="link.children">
                                <button
                                    type="button"
                                    class="flex w-full items-center justify-between py-4 text-lg font-medium text-white"
                                    :aria-expanded="mobileSolutionsOpen"
                                    aria-controls="mobile-solutions"
                                    @click="mobileSolutionsOpen = !mobileSolutionsOpen"
                                >
                                    {{ link.label }}
                                    <Icon
                                        name="chevron-down"
                                        :class="['size-5 text-gold-400 transition-transform', mobileSolutionsOpen ? 'rotate-180' : '']"
                                    />
                                </button>
                                <ul v-show="mobileSolutionsOpen" id="mobile-solutions" class="space-y-1 pb-4 pl-1">
                                    <li v-for="item in link.children" :key="item.slug">
                                        <Link
                                            :href="item.href"
                                            class="flex items-center gap-3 rounded-lg px-2 py-2.5 text-navy-200 hover:text-white"
                                        >
                                            <Icon :name="item.icon" class="size-5 text-gold-400" />
                                            {{ item.name }}
                                        </Link>
                                    </li>
                                    <li>
                                        <Link href="/solutions" class="block px-2 py-2.5 text-sm font-semibold text-gold-400">
                                            {{ t('View all solutions') }}
                                        </Link>
                                    </li>
                                </ul>
                            </template>
                            <Link
                                v-else
                                :href="link.href"
                                :aria-current="isActive(link.href) ? 'page' : undefined"
                                :class="['block py-4 text-lg font-medium', isActive(link.href) ? 'text-gold-400' : 'text-white']"
                            >
                                {{ link.label }}
                            </Link>
                        </li>
                    </ul>

                    <div class="mt-8 grid gap-3 sm:grid-cols-2">
                        <AppButton href="/get-a-proposal" block>{{ t('Get a Proposal') }}</AppButton>
                        <AppButton href="/become-a-partner" variant="outline-light" block>{{ t('Become a Partner') }}</AppButton>
                    </div>

                    <div class="mt-8 flex flex-wrap items-center justify-between gap-4 border-t border-white/10 pt-6 text-navy-200">
                        <a
                            v-if="whatsapp"
                            :href="whatsapp"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-2 hover:text-white"
                        >
                            <Icon name="whatsapp" class="size-5 text-[#25D366]" /> {{ t('WhatsApp Us') }}
                        </a>
                        <Link href="/client-login" class="inline-flex items-center gap-2 hover:text-white">
                            <Icon name="user" class="size-5" /> {{ t('Client Login') }}
                        </Link>
                        <LanguageSwitcher />
                    </div>
                </nav>
            </div>
        </Transition>
    </header>
</template>
