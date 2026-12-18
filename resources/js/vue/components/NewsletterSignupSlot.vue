<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import NewsletterSignup from './NewsletterSignup.vue';

// Reads the page; the section itself takes none, so its stories need no page.
// Hidden until a provider is chosen (NEWSLETTER_DRIVER).
const page = usePage();
</script>

<template>
    <NewsletterSignup v-if="page.props.newsletter?.enabled" />
</template>
