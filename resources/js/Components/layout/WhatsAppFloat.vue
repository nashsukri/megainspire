<script setup>
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useTrans } from '@/composables/useTrans';
import Icon from '../ui/Icon.vue';

const page = usePage();
const { t } = useTrans();
const url = computed(() => page.props.contact?.whatsapp_url);
</script>

<template>
    <!-- Wrapped in a landmark so the floating button isn't orphaned content for screen readers. -->
    <aside v-if="url" :aria-label="t('WhatsApp')">
        <a
            :href="url"
            target="_blank"
            rel="noopener noreferrer"
            class="fixed right-5 bottom-5 z-40 flex size-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-lg shadow-ink-950/25 transition hover:scale-105 focus-visible:outline-offset-4 sm:right-8 sm:bottom-8"
        >
            <Icon name="whatsapp" class="size-7" />
            <span class="sr-only">{{ t('Chat with us on WhatsApp') }}</span>
        </a>
    </aside>
</template>
