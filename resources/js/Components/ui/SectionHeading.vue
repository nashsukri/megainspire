<script setup>
defineProps({
    eyebrow: { type: String, default: null },
    title: { type: String, required: true },
    intro: { type: String, default: null },
    align: { type: String, default: 'left' }, // left | center
    theme: { type: String, default: 'light' }, // light | dark (dark = on navy background)
    as: { type: String, default: 'h2' },
});
</script>

<template>
    <div :class="['max-w-3xl', align === 'center' ? 'mx-auto text-center' : '']">
        <p v-if="eyebrow" :class="['eyebrow mb-4', theme === 'dark' ? 'text-gold-400' : 'text-gold-800']">
            {{ eyebrow }}
        </p>
        <component
            :is="as"
            :class="[
                'text-3xl leading-tight font-bold sm:text-4xl lg:text-[2.75rem]',
                theme === 'dark' ? 'text-white' : 'text-navy-900',
            ]"
        >
            {{ title }}
        </component>
        <p
            v-if="intro"
            :class="['mt-5 text-lg leading-relaxed', theme === 'dark' ? 'text-navy-200' : 'text-slate-text']"
        >
            {{ intro }}
        </p>
        <slot />
    </div>
</template>
