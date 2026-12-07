<script setup>
import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useTrans } from '@/composables/useTrans';
import Icon from '../ui/Icon.vue';

defineProps({ theme: { type: String, default: 'dark' } });

const page = usePage();
const { t } = useTrans();
const locales = computed(() => page.props.app.locales);
const current = computed(() => page.props.app.locale);

const switchTo = (code) => {
    if (code !== current.value) router.post(`/locale/${code}`, {}, { preserveScroll: true });
};
</script>

<template>
    <div class="flex items-center gap-1.5" role="group" :aria-label="t('Language')">
        <Icon name="globe" :class="['size-4', theme === 'dark' ? 'text-navy-200' : 'text-slate-text']" />
        <button
            v-for="(label, code) in locales"
            :key="code"
            type="button"
            :lang="code"
            :aria-pressed="code === current"
            :title="label"
            :class="[
                'rounded px-1.5 py-0.5 text-xs font-semibold tracking-wider uppercase transition',
                code === current
                    ? theme === 'dark'
                        ? 'text-gold-400'
                        : 'text-gold-800'
                    : theme === 'dark'
                      ? 'text-navy-200 hover:text-white'
                      : 'text-slate-text hover:text-navy-900',
            ]"
            @click="switchTo(code)"
        >
            {{ code === 'ms' ? 'BM' : code.toUpperCase() }}
            <span class="sr-only">— {{ label }}</span>
        </button>
    </div>
</template>
