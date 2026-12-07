<script setup>
/**
 * Brand button. Renders an Inertia <Link> for internal URLs, an <a> for external URLs
 * (opened safely in a new tab) and a <button> when no href is given.
 */
import Link from '@/Components/ui/LocaleLink.vue';
import { computed } from 'vue';
import { useTrans } from '@/composables/useTrans';
import Icon from './Icon.vue';

const { t } = useTrans();

const props = defineProps({
    href: { type: String, default: null },
    variant: { type: String, default: 'primary' }, // primary | dark | outline | outline-light | ghost | ghost-light
    size: { type: String, default: 'md' }, // sm | md | lg
    icon: { type: String, default: null },
    iconLeft: { type: String, default: null },
    external: { type: Boolean, default: null },
    type: { type: String, default: 'button' },
    block: { type: Boolean, default: false },
});

const isExternal = computed(() => props.external ?? (!!props.href && /^(https?:)?\/\//.test(props.href)));

const variants = {
    primary: 'bg-gold-400 text-navy-950 hover:bg-gold-300 shadow-sm shadow-gold-900/10',
    dark: 'bg-navy-900 text-white hover:bg-navy-800',
    outline: 'border border-navy-900/20 text-navy-900 hover:border-navy-900 hover:bg-navy-900 hover:text-white',
    'outline-light': 'border border-white/30 text-white hover:border-gold-400 hover:text-gold-300',
    ghost: 'text-navy-900 hover:text-gold-700',
    'ghost-light': 'text-white/90 hover:text-gold-300',
};

const sizes = {
    sm: 'px-4 py-2 text-sm gap-2',
    md: 'px-6 py-3 text-[0.95rem] gap-2.5',
    lg: 'px-7 py-4 text-base gap-3',
};

const classes = computed(() => [
    'group inline-flex items-center justify-center rounded-full font-semibold whitespace-nowrap transition duration-200 ease-out',
    'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold-400 disabled:cursor-not-allowed disabled:opacity-60',
    variants[props.variant] ?? variants.primary,
    props.variant.startsWith('ghost') ? 'px-0 py-2' : sizes[props.size],
    props.block ? 'w-full' : '',
]);

const component = computed(() => (!props.href ? 'button' : isExternal.value ? 'a' : Link));
const attrs = computed(() => {
    if (!props.href) return { type: props.type };
    if (isExternal.value) return { href: props.href, target: '_blank', rel: 'noopener noreferrer' };
    return { href: props.href };
});
</script>

<template>
    <component :is="component" v-bind="attrs" :class="classes">
        <Icon v-if="iconLeft" :name="iconLeft" class="size-5 shrink-0" />
        <span><slot /></span>
        <Icon
            v-if="icon"
            :name="icon"
            class="size-4 shrink-0 transition-transform duration-200 group-hover:translate-x-0.5"
        />
        <span v-if="isExternal && href" class="sr-only">({{ t('opens in a new tab') }})</span>
    </component>
</template>
