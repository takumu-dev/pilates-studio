<script setup lang="ts">
import { Form, Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import FormField from '@/components/FormField.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/texts';
import { locationNames, roleNames } from '@/modules/people/roles';
import type { TeamRole } from '@/modules/people/types';
import type { Location } from '@/modules/places/types';

const props = defineProps<{
    invitation: { name: string; email: string; roles: TeamRole[] };
    locations: Location[];
    passwordRules: string;
}>();

const page = usePage();
const title = t('people.invitation.title', {
    name: props.invitation.name.split(' ')[0] ?? '',
});

setLayoutProps({ title, description: t('people.invitation.description') });
</script>

<template>
    <Head :title="title" />

    <!-- The signature is in the address, so the form uses the address of this page. -->
    <Form
        v-slot="{ errors, processing }"
        :action="page.url"
        method="post"
        :reset-on-error="['password', 'password_confirmation']"
        class="grid gap-4"
    >
        <dl class="grid gap-2 rounded-lg bg-muted px-4 py-3">
            <div>
                <dt class="text-sm text-muted-foreground">
                    {{ t('auth.email') }}
                </dt>
                <dd class="wrap-anywhere">{{ invitation.email }}</dd>
            </div>
            <div>
                <dt class="text-sm text-muted-foreground">
                    {{ t('people.team.roles') }}
                </dt>
                <dd>
                    {{ roleNames(invitation.roles) }},
                    {{
                        locationNames(
                            invitation.roles,
                            locations.map(({ id }) => id),
                            locations,
                        )
                    }}
                </dd>
            </div>
        </dl>
        <FormField
            id="password"
            v-slot="field"
            :label="t('auth.reset_password.new_password')"
            :error="errors.password"
        >
            <PasswordInput
                v-bind="field"
                name="password"
                autocomplete="new-password"
                autofocus
                :passwordrules="passwordRules"
            />
        </FormField>
        <FormField
            id="password_confirmation"
            v-slot="field"
            :label="t('auth.password_again')"
            :error="errors.password_confirmation"
        >
            <PasswordInput
                v-bind="field"
                name="password_confirmation"
                autocomplete="new-password"
                :passwordrules="passwordRules"
            />
        </FormField>
        <Button type="submit" :disabled="processing">
            <Spinner v-if="processing" />
            {{ t('people.invitation.accept') }}
        </Button>
    </Form>
</template>
