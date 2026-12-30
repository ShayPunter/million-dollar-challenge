<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';

const form = useForm({
    google_password: '',
});

const unlink = () => {
    form.delete(route('profile.google.destroy'), {
        preserveScroll: true,
        onFinish: () => form.reset(),
    });
};
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                Google Account
            </h2>

            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                A Google account is linked, and can sign in here. Remove it if
                you don't recognise it or no longer use it. Changing your email
                address removes it too.
            </p>
        </header>

        <form class="mt-6 space-y-6" @submit.prevent="unlink">
            <div>
                <InputLabel for="google_password" value="Current password" />

                <TextInput
                    id="google_password"
                    v-model="form.google_password"
                    type="password"
                    class="mt-1 block w-full"
                    required
                    autocomplete="current-password"
                />

                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    Never set a password? Log out and use "Forgot your
                    password?" on the login page first.
                </p>

                <InputError class="mt-2" :message="form.errors.google_password" />
            </div>

            <SecondaryButton type="submit" :disabled="form.processing">
                Remove Google account
            </SecondaryButton>
        </form>
    </section>
</template>
