<script setup lang="ts">
import { Button } from '@/components/ui/button';
import CardLayout from '@/layouts/CardLayout.vue';
import { Form } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import { computed, onMounted } from 'vue';
import IconCheck from '~icons/lucide/check';
import IconClock from '~icons/lucide/clock';
import IconMail from '~icons/lucide/mail';
import IconWarning from '~icons/lucide/triangle-alert';
import { remember } from '../../lib/subscription';

const props = defineProps<{
    state: 'pending' | 'confirmed' | 'expired' | 'failed';
    email?: string;
    resendUrl?: string;
}>();

// So the signup form shows this outcome on the next page too.
onMounted(() => {
    if (
        props.email &&
        (props.state === 'pending' || props.state === 'confirmed')
    ) {
        remember(
            props.state === 'confirmed' ? 'subscribed' : 'pending',
            props.email,
        );
    }
});

const title = computed(
    () =>
        ({
            pending: trans('Check your inbox'),
            confirmed: trans("You're subscribed"),
            expired: trans('Confirmation link no longer valid'),
            failed: trans('Something went wrong'),
        })[props.state],
);

const description = computed(
    () =>
        ({
            pending: props.email
                ? trans(
                      'We sent a confirmation link to :email. Click it to finish signing up.',
                      { email: props.email },
                  )
                : trans(
                      'We sent you a confirmation link. Click it to finish signing up.',
                  ),
            confirmed: trans(
                "You're all set to receive our emails. Unsubscribe at any time.",
            ),
            expired: trans(
                'This link is no longer valid. Request a new one below.',
            ),
            failed: trans(
                "We couldn't complete your subscription. Please try again later.",
            ),
        })[props.state],
);

const icon = computed(
    () =>
        ({
            pending: IconMail,
            confirmed: IconCheck,
            expired: IconClock,
            failed: IconWarning,
        })[props.state],
);
</script>

<template>
    <CardLayout :title="title" :description="description">
        <template #icon>
            <!-- One ternary: two background utilities on one element resolve by
                 stylesheet order, not by which was written last. -->
            <span
                class="flex size-12 items-center justify-center rounded-full"
                :class="
                    state === 'failed' || state === 'expired'
                        ? 'bg-destructive'
                        : 'bg-primary'
                "
                data-testid="newsletter-status-icon"
            >
                <component :is="icon" class="size-6 text-white" />
            </span>
        </template>
        <div data-testid="newsletter-status" :data-state="state">
            <Form
                v-if="state === 'expired'"
                :action="resendUrl"
                method="post"
                data-testid="newsletter-resend-form"
                disable-while-processing
            >
                <Button type="submit" class="w-full">
                    {{ $t('Resend confirmation email') }}
                </Button>
            </Form>
        </div>

        <template #outside>
            <a
                href="/"
                class="text-muted-foreground mt-6 block text-center text-sm"
            >
                {{ $t('Back to homepage') }}
            </a>
        </template>
    </CardLayout>
</template>
