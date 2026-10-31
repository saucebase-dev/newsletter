<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { InputGroup, InputGroupInput } from '@/components/ui/input-group';
import { Separator } from '@/components/ui/separator';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const form = useForm({ name: '', email: '' });

/** The address the confirmation went to; set, it replaces the form. */
const sentTo = ref<string | null>(null);

function subscribe() {
    form.post(route('newsletter.subscribe'), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            sentTo.value = form.email;
            form.reset();
        },
    });
}
</script>

<template>
    <div
        v-if="sentTo"
        class="mx-auto flex max-w-xl flex-col items-center gap-2"
        data-testid="newsletter-sent"
    >
        <p class="text-foreground text-base font-semibold">
            {{ $t('Check your inbox') }}
        </p>
        <p class="text-muted-foreground text-sm">
            {{
                $t(
                    'We sent a confirmation link to :email. Click it to finish signing up.',
                    { email: sentTo },
                )
            }}
        </p>
        <button
            type="button"
            class="text-muted-foreground hover:text-foreground cursor-pointer text-sm underline underline-offset-2"
            data-testid="newsletter-change-email"
            @click="sentTo = null"
        >
            {{ $t('Use a different email') }}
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
            class="bg-muted/90 border-muted-foreground/20 h-auto min-w-0 flex-auto rounded-full shadow-none"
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
