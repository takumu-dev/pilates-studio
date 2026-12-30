<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { TriangleAlert } from '@lucide/vue';
import { useTemplateRef } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import FormField from '@/components/FormField.vue';
import Heading from '@/components/Heading.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { t } from '@/lib/texts';

const passwordInput = useTemplateRef('passwordInput');
</script>

<template>
    <section class="grid gap-4">
        <Heading
            :title="t('settings.delete_account.title')"
            :description="t('settings.delete_account.description')"
        />
        <div class="grid justify-items-start gap-4">
            <Alert variant="destructive">
                <TriangleAlert aria-hidden="true" />
                <AlertTitle>{{
                    t('settings.delete_account.warning')
                }}</AlertTitle>
                <AlertDescription>{{
                    t('settings.delete_account.warning_text')
                }}</AlertDescription>
            </Alert>
            <Dialog>
                <DialogTrigger as-child>
                    <Button
                        variant="destructive"
                        data-test="delete-user-button"
                        >{{ t('settings.delete_account.title') }}</Button
                    >
                </DialogTrigger>
                <DialogContent>
                    <Form
                        v-slot="{ errors, processing, reset, clearErrors }"
                        v-bind="ProfileController.destroy.form()"
                        reset-on-success
                        :options="{
                            preserveScroll: true,
                        }"
                        class="space-y-6"
                        @error="() => passwordInput?.focus()"
                    >
                        <DialogHeader class="space-y-3">
                            <DialogTitle>{{
                                t('settings.delete_account.question')
                            }}</DialogTitle>
                            <DialogDescription>
                                {{ t('settings.delete_account.question_text') }}
                            </DialogDescription>
                        </DialogHeader>

                        <FormField
                            id="password"
                            v-slot="field"
                            :label="t('auth.password_label')"
                            :error="errors.password"
                        >
                            <PasswordInput
                                v-bind="field"
                                ref="passwordInput"
                                name="password"
                            />
                        </FormField>

                        <DialogFooter class="gap-2">
                            <DialogClose as-child>
                                <Button
                                    variant="outline"
                                    @click="
                                        () => {
                                            clearErrors();
                                            reset();
                                        }
                                    "
                                >
                                    {{ t('settings.delete_account.cancel') }}
                                </Button>
                            </DialogClose>

                            <Button
                                type="submit"
                                variant="destructive"
                                :disabled="processing"
                                data-test="confirm-delete-user-button"
                            >
                                {{ t('settings.delete_account.title') }}
                            </Button>
                        </DialogFooter>
                    </Form>
                </DialogContent>
            </Dialog>
        </div>
    </section>
</template>
