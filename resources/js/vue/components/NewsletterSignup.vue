<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';
import type { RememberedSubscription } from '../../lib/subscription';
import NewsletterForm from './NewsletterForm.vue';

/** `site::content.after` renders on every public page, for guests and users alike. */

/** Follows the form, so the heading stops asking someone who already signed up. */
const shown = ref<RememberedSubscription | null>(null);

const copy = computed(
    () =>
        ({
            none: {
                title: trans('Subscribe to our newsletter'),
                text: trans(
                    'Get the latest news and updates delivered to your inbox. No spam, unsubscribe anytime.',
                ),
            },
            pending: {
                title: trans('Almost there'),
                text: trans('Check your inbox to confirm your subscription.'),
            },
            subscribed: {
                title: trans('Thanks for subscribing'),
                text: trans('Watch your inbox for our next update.'),
            },
        })[shown.value?.state ?? 'none'],
);
</script>

<template>
    <section class="bg-foreground/3 py-16 sm:py-24 lg:py-32">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="mx-auto max-w-xl text-center">
                <div>
                    <template v-if="!shown">
                        <h2
                            class="text-foreground text-4xl font-semibold tracking-tight"
                        >
                            {{ copy.title }}
                        </h2>
                        <p class="text-muted-foreground mt-4 mb-6 text-lg">
                            {{ copy.text }}
                        </p>
                    </template>
                    <NewsletterForm @change="shown = $event">
                        <!-- Signed up: the icon leads, so the title moves under it. -->
                        <template #heading>
                            <h2
                                class="text-foreground mt-3 text-4xl font-semibold tracking-tight"
                            >
                                {{ copy.title }}
                            </h2>
                            <p class="text-muted-foreground mb-3 text-xl">
                                {{ copy.text }}
                            </p>
                        </template>
                    </NewsletterForm>
                    <p
                        v-if="!shown"
                        class="text-muted-foreground mt-4 text-sm"
                        data-testid="newsletter-privacy"
                    >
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
