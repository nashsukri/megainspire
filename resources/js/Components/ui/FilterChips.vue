<script setup>
/** Link-based filter chips (work without JavaScript and are crawlable). */
import Link from '@/Components/ui/LocaleLink.vue';

defineProps({
    label: { type: String, required: true },
    options: { type: Array, required: true }, // [{ label, href, active }]
});
</script>

<template>
    <nav :aria-label="label">
        <ul class="flex flex-wrap gap-2">
            <li v-for="option in options" :key="option.href">
                <Link
                    :href="option.href"
                    preserve-scroll
                    :aria-current="option.active ? 'true' : undefined"
                    :class="[
                        'inline-flex items-center rounded-full px-4 py-2 text-sm font-semibold transition',
                        option.active ? 'bg-navy-900 text-white' : 'bg-white text-navy-900 ring-1 ring-navy-900/15 hover:ring-navy-900/40',
                    ]"
                >
                    {{ option.label }}
                </Link>
            </li>
        </ul>
    </nav>
</template>
