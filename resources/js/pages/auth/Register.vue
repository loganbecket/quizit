<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

const props = defineProps<{
    passwordRules: string;
    turnstileSiteKey?: string | null;
}>();

type TurnstileApi = {
    render: (
        element: HTMLElement,
        options: { sitekey: string; theme?: string },
    ) => string;
    reset: (widgetId: string) => void;
    remove: (widgetId: string) => void;
};

declare global {
    interface Window {
        turnstile?: TurnstileApi;
    }
}

const turnstileScript =
    'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
const turnstileElement = ref<HTMLElement | null>(null);
let turnstileWidgetId: string | null = null;

function loadTurnstile(): Promise<TurnstileApi> {
    if (window.turnstile) {
        return Promise.resolve(window.turnstile);
    }

    return new Promise((resolve, reject) => {
        let script = document.querySelector<HTMLScriptElement>(
            `script[src="${turnstileScript}"]`,
        );

        if (!script) {
            script = document.createElement('script');
            script.src = turnstileScript;
            script.async = true;
            document.head.appendChild(script);
        }

        script.addEventListener('load', () => resolve(window.turnstile!));
        script.addEventListener('error', reject);
    });
}

function resetTurnstile(): void {
    if (window.turnstile && turnstileWidgetId) {
        window.turnstile.reset(turnstileWidgetId);
    }
}

onMounted(async () => {
    if (!props.turnstileSiteKey) {
        return;
    }

    const turnstile = await loadTurnstile();

    if (turnstileElement.value) {
        turnstileWidgetId = turnstile.render(turnstileElement.value, {
            sitekey: props.turnstileSiteKey,
            theme: 'auto',
        });
    }
});

onBeforeUnmount(() => {
    if (window.turnstile && turnstileWidgetId) {
        window.turnstile.remove(turnstileWidgetId);
    }
});

defineOptions({
    layout: {
        title: 'Create an account',
        description: 'Enter your details below to create your account',
    },
});
</script>

<template>
    <Head title="Register" />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        @error="resetTurnstile"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="name">Name</Label>
                <Input
                    id="name"
                    type="text"
                    required
                    v-focus
                    :tabindex="1"
                    autocomplete="name"
                    name="name"
                    placeholder="Full name"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Email address</Label>
                <Input
                    id="email"
                    type="email"
                    required
                    :tabindex="2"
                    autocomplete="email"
                    name="email"
                    placeholder="email@example.com"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="password">Password</Label>
                <PasswordInput
                    id="password"
                    required
                    :tabindex="3"
                    autocomplete="new-password"
                    name="password"
                    placeholder="Password"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">Confirm password</Label>
                <PasswordInput
                    id="password_confirmation"
                    required
                    :tabindex="4"
                    autocomplete="new-password"
                    name="password_confirmation"
                    placeholder="Confirm password"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <div class="sr-only" aria-hidden="true">
                <label for="website">Website</label>
                <input
                    id="website"
                    type="text"
                    name="website"
                    tabindex="-1"
                    autocomplete="off"
                />
            </div>

            <div v-if="turnstileSiteKey" class="grid gap-2">
                <div ref="turnstileElement" class="flex justify-center" />
                <InputError :message="errors['cf-turnstile-response']" />
            </div>

            <Button
                type="submit"
                class="mt-2 w-full"
                tabindex="5"
                :disabled="processing"
                data-test="register-user-button"
            >
                <Spinner v-if="processing" />
                Create account
            </Button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            Already have an account?
            <TextLink
                :href="login()"
                class="underline underline-offset-4"
                :tabindex="6"
                >Log in</TextLink
            >
        </div>
    </Form>
</template>
