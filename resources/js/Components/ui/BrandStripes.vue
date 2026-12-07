<script setup>
/**
 * Graphic elements from the Brand Identity Guideline (section 07). Decorative only; position with classes.
 *
 * variant: stripe = Main Stripe (black + pink parallelograms)
 *          corner = Corner Shape (pink band with a layered shadow band), sits in a bottom/top-right corner
 * tone:    dark   = on black backgrounds (the black stripe becomes translucent white)
 *          light  = on white / light grey backgrounds
 */
defineProps({
    variant: { type: String, default: 'stripe' },
    tone: { type: String, default: 'dark' },
});
</script>

<template>
    <svg v-if="variant === 'stripe'" viewBox="0 0 120 40" aria-hidden="true" focusable="false">
        <path d="M22 0h30L30 40H0z" :fill="tone === 'dark' ? '#FFFFFF' : '#000000'" :fill-opacity="tone === 'dark' ? 0.9 : 1" />
        <path d="M62 0h30L70 40H40z" fill="#FF2B83" />
    </svg>
    <svg v-else viewBox="0 0 400 240" preserveAspectRatio="xMaxYMax slice" aria-hidden="true" focusable="false">
        <path d="M400 30v210H150z" :fill="tone === 'dark' ? '#FFFFFF' : '#000000'" :fill-opacity="tone === 'dark' ? 0.06 : 0.85" />
        <path d="M400 92v148H228z" fill="#FF2B83" />
        <path d="M400 170v70h-80z" :fill="tone === 'dark' ? '#000000' : '#FFFFFF'" :fill-opacity="tone === 'dark' ? 0.55 : 0.35" />
    </svg>
</template>
