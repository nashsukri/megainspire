<script setup>
/** Accessible pagination for Laravel paginator payloads (Inertia links preserve scroll to top). */
import Link from '@/Components/ui/LocaleLink.vue';
import { computed } from 'vue';
import { useTrans } from '@/composables/useTrans';
import Icon from './Icon.vue';

const props = defineProps({ paginator: { type: Object, required: true } });
const { t } = useTrans();

// Numbered links only; Laravel's own "Previous/Next" labels are replaced by translated ones.
const pages = computed(() => (props.paginator.links ?? []).slice(1, -1));
</script>

<template>
    <nav v-if="paginator.last_page > 1" :aria-label="t('Pagination')" class="mt-14 flex items-center justify-center gap-2">
        <Link
            v-if="paginator.prev_page_url"
            :href="paginator.prev_page_url"
            class="inline-flex size-11 items-center justify-center rounded-full border border-navy-900/15 text-navy-900 hover:border-navy-900"
            :aria-label="t('Previous page')"
            rel="prev"
        >
            <Icon name="chevron-right" class="size-4 rotate-180" />
        </Link>
        <template v-for="(link, i) in pages" :key="i">
            <span v-if="!link.url" class="px-2 text-slate-text" aria-hidden="true">…</span>
            <Link
                v-else
                :href="link.url"
                :aria-current="link.active ? 'page' : undefined"
                :aria-label="t('Page :number', { number: link.label })"
                :class="[
                    'inline-flex size-11 items-center justify-center rounded-full text-sm font-semibold',
                    link.active ? 'bg-navy-900 text-white' : 'border border-navy-900/15 text-navy-900 hover:border-navy-900',
                ]"
            >
                {{ link.label }}
            </Link>
        </template>
        <Link
            v-if="paginator.next_page_url"
            :href="paginator.next_page_url"
            class="inline-flex size-11 items-center justify-center rounded-full border border-navy-900/15 text-navy-900 hover:border-navy-900"
            :aria-label="t('Next page')"
            rel="next"
        >
            <Icon name="chevron-right" class="size-4" />
        </Link>
    </nav>
</template>
