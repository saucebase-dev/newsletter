<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { InputGroup, InputGroupInput } from '@/components/ui/input-group';
import { Separator } from '@/components/ui/separator';
import { useForm } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import { computed, onMounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import IconCheck from '~icons/lucide/check';
import {
    afterSubmit,
    forget,
    recall,
    type RememberedSubscription,
} from '../../lib/subscription';

const emit = defineEmits<{
    /** The shown state changed, so a wrapping section can follow it. */
    change: [shown: RememberedSubscription | null];
}>();

const form = useForm({ name: '', email: '' });

/** This browser's last signup; set, it replaces the form. */
const shown = ref<RememberedSubscription | null>(null);

// On mount, not at setup: SSR has no localStorage, and the markup must match.
onMounted(() => {
    shown.value = recall();
});

watch(shown, (value) => emit('change', value));

/** Split around `:email` so the address can be styled inside the sentence. */
const emailLine = computed(() =>
    trans(':email is on the list.').split(':email'),
);

function subscribe() {
    const email = form.email;

    form.post(route('newsletter.subscribe'), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: (page) => {
            const pending = afterSubmit(page.component, email);

            if (pending) {
                shown.value = pending;
                // Said once, here: the form can't tell when they confirm from their mail app.
                toast.info(trans('Check your inbox'), {
                    testId: 'newsletter-confirm-toast',
                    description: trans(
                        'We sent a confirmation link to :email. Click it to finish signing up.',
                        { email },
                    ),
                });
            }
            form.reset();
        },
    });
}

function useAnotherEmail() {
    forget();
    shown.value = null;
}
</script>

<template>
    <div
        v-if="shown"
        class="mx-auto flex max-w-xl flex-col items-center gap-3"
        :data-testid="
            shown.state === 'pending'
                ? 'newsletter-sent'
                : 'newsletter-subscribed'
        "
    >
        <span
            class="bg-primary flex size-16 items-center justify-center rounded-full"
            data-testid="newsletter-state-icon"
        >
            <IconCheck class="size-8 text-white" />
        </span>
        <!-- Under the icon: a wrapping section puts its title here. -->
        <slot name="heading" />
        <p
            v-if="shown.state === 'subscribed'"
            class="text-muted-foreground text-base"
        >
            {{ emailLine[0]
            }}<strong class="text-foreground font-semibold">{{
                shown.email
            }}</strong
            >{{ emailLine[1] }}
        </p>
        <button
            type="button"
            class="text-muted-foreground hover:text-foreground cursor-pointer text-base underline underline-offset-2"
            data-testid="newsletter-change-email"
            @click="useAnotherEmail"
        >
            {{
                shown.state === 'pending'
                    ? $t('Use a different email')
                    : $t('Subscribe another email')
            }}
        </button>
    </div>
    <form
        v-else
        class="mx-auto flex max-w-xl items-center gap-2"
        data-testid="newsletter-form"
        @submit.prevent="subscribe"
    >
        <label for="newsletter-name" class="sr-only">{{ $t('Name') }}</label>
        <label for="newsletter-email" class="sr-only">
            {{ $t('Email address') }}
        </label>
        <InputGroup
            class="bg-muted/90 border-muted-foreground/20 h-auto min-w-0 flex-auto overflow-hidden rounded-full shadow-none"
        >
            <InputGroupInput
                id="newsletter-name"
                v-model="form.name"
                type="text"
                name="name"
                autocomplete="given-name"
                :disabled="form.processing"
                :placeholder="$t('Your name')"
                class="w-32 flex-none px-6 py-2.5 text-sm font-semibold"
            />
            <Separator
                orientation="vertical"
                class="bg-muted-foreground/20 h-5!"
            />
            <InputGroupInput
                id="newsletter-email"
                v-model="form.email"
                type="email"
                name="email"
                required
                autocomplete="email"
                :disabled="form.processing"
                :placeholder="$t('Enter your email')"
                class="px-6 py-2.5 text-sm font-semibold"
                data-testid="newsletter-email"
            />
        </InputGroup>
        <Button
            type="submit"
            data-testid="newsletter-submit"
            :disabled="form.processing"
            class="h-auto shrink-0 rounded-full px-6 py-2.5 text-sm font-semibold"
        >
            {{ $t('Subscribe') }}
        </Button>
    </form>
    <p v-if="form.errors.email" class="text-destructive mt-2 text-sm">
        {{ form.errors.email }}
    </p>
    <p v-if="form.errors.name" class="text-destructive mt-2 text-sm">
        {{ form.errors.name }}
    </p>
</template>
