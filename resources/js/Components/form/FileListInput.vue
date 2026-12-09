<script setup>
/**
 * Multiple-file picker bound to an array (v-model). Files can be added in several
 * rounds and removed individually; size and count limits are checked before upload
 * (the server validates again).
 */
import { ref } from 'vue';
import { useTrans } from '@/composables/useTrans';

const model = defineModel({ type: Array, default: () => [] });
const props = defineProps({
    id: { type: String, required: true },
    accept: { type: Array, default: () => [] },
    maxFiles: { type: Number, default: 5 },
    maxMb: { type: Number, default: 10 },
    describedby: { type: String, default: undefined },
    invalid: { type: String, default: undefined },
});
const emit = defineEmits(['error']);
const { t } = useTrans();
const input = ref(null);

const formatSize = (bytes) => (bytes >= 1048576 ? `${(bytes / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`);

const onChange = (event) => {
    const picked = Array.from(event.target.files ?? []);
    const tooLarge = picked.filter((f) => f.size > props.maxMb * 1048576);
    const accepted = picked.filter((f) => f.size <= props.maxMb * 1048576);
    const room = props.maxFiles - model.value.length;

    let error = null;
    if (tooLarge.length) error = t('The file must not be larger than :size MB.', { size: props.maxMb });
    if (accepted.length > room) error = t('You can upload up to :count files here.', { count: props.maxFiles });

    model.value = [...model.value, ...accepted.slice(0, Math.max(0, room))];
    emit('error', error);
    event.target.value = '';
};

const remove = (index) => {
    model.value = model.value.filter((_, i) => i !== index);
    emit('error', null);
};
</script>

<template>
    <div>
        <input
            :id="id"
            ref="input"
            type="file"
            multiple
            :accept="accept.map((x) => '.' + x).join(',')"
            :disabled="model.length >= maxFiles"
            class="block w-full text-sm text-slate-text file:mr-4 file:rounded-full file:border-0 file:bg-ink-900 file:px-5 file:py-2.5 file:font-semibold file:text-white hover:file:bg-ink-800 disabled:opacity-60 sm:w-auto"
            :aria-invalid="invalid"
            :aria-describedby="describedby"
            @change="onChange"
        />
        <ul v-if="model.length" class="mt-3 space-y-2" :aria-label="t('Selected files')">
            <li
                v-for="(file, index) in model"
                :key="`${file.name}-${index}`"
                class="flex items-center justify-between gap-3 rounded-xl bg-mist px-4 py-2 text-sm"
            >
                <span class="min-w-0 truncate text-charcoal"
                    >{{ file.name }} <span class="text-slate-text">· {{ formatSize(file.size) }}</span></span
                >
                <button type="button" class="shrink-0 font-semibold text-ink-900 underline" @click="remove(index)">
                    {{ t('Remove') }}<span class="sr-only"> {{ file.name }}</span>
                </button>
            </li>
        </ul>
    </div>
</template>
