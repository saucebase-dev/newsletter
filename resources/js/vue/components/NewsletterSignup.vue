<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import NewsletterForm from './NewsletterForm.vue';

/** `site::content.after` renders on every public page; the form is only for guests. */
const page = usePage();
const isGuest = computed(
    () => (page.props.auth as { user?: unknown } | undefined)?.user == null,
);
</script>

<template>
    <section v-if="isGuest" class="bg-foreground/3 py-16 sm:py-24 lg:py-32">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="mx-auto max-w-xl text-center">
                <div>
                    <h2
                        class="text-foreground text-4xl font-semibold tracking-tight"
                    >
                        {{ $t('Subscribe to our newsletter') }}
                    </h2>
                    <p class="text-muted-foreground mt-4 mb-6 text-lg">
                        {{
                            $t(
                                'Get the latest news and updates delivered to your inbox. No spam, unsubscribe anytime.',
                            )
                        }}
                    </p>
                    <NewsletterForm />
                    <p class="text-muted-foreground mt-4 text-sm">
                        {{ $t('We care about your data.') }}
                        <Link
                            :href="route('privacy')"
                            class="hover:text-foreground underline underline-offset-2"
                        >
                            {{ $t('Read our privacy policy.') }}
                        </Link>
                    </p>
                </div>
            </div>
        </div>
    </section>
</template>
