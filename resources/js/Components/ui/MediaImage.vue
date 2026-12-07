<script setup>
/**
 * Responsive, lazy-loaded image with a branded placeholder when no photography is available yet.
 * Placeholders are decorative (aria-hidden) so screen readers are not told about missing photos.
 */
import { useId } from 'vue';
import Icon from './Icon.vue';

const patternId = `mi-grid-${useId()}`;

defineProps({
    src: { type: String, default: null },
    srcset: { type: String, default: null },
    sizes: { type: String, default: '(min-width: 1024px) 33vw, 100vw' },
    alt: { type: String, default: '' },
    eager: { type: Boolean, default: false },
    icon: { type: String, default: 'photo' },
    tone: { type: String, default: 'navy' }, // navy | mist
    imgClass: { type: String, default: '' },
});
</script>

<template>
    <div class="relative overflow-hidden">
        <img
            v-if="src"
            :src="src"
            :srcset="srcset || undefined"
            :sizes="srcset ? sizes : undefined"
            :alt="alt"
            :loading="eager ? 'eager' : 'lazy'"
            :fetchpriority="eager ? 'high' : undefined"
            decoding="async"
            :class="['h-full w-full object-cover', imgClass]"
        />
        <div
            v-else
            aria-hidden="true"
            :class="[
                'flex h-full w-full items-center justify-center',
                tone === 'navy' ? 'bg-navy-900 text-gold-400/70' : 'bg-mist text-navy-200',
            ]"
        >
            <svg class="absolute inset-0 h-full w-full opacity-[0.14]" preserveAspectRatio="none">
                <defs>
                    <pattern :id="patternId" width="28" height="28" patternUnits="userSpaceOnUse">
                        <path d="M28 0H0V28" fill="none" stroke="currentColor" stroke-width="0.6" />
                    </pattern>
                </defs>
                <rect width="100%" height="100%" :fill="`url(#${patternId})`" />
            </svg>
            <Icon :name="icon" class="relative size-10" />
        </div>
        <slot />
    </div>
</template>
