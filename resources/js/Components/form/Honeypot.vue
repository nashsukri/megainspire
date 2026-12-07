<script setup>
/** Spam trap: hidden from people and assistive tech; bots that fill it are rejected server-side. */
const model = defineModel({ type: String, default: '' });
</script>

<template>
    <div class="absolute -left-[9999px] h-px w-px overflow-hidden" aria-hidden="true">
        <label for="company_website">Company website</label>
        <input id="company_website" v-model="model" type="text" name="company_website" tabindex="-1" autocomplete="off" />
    </div>
</template>
