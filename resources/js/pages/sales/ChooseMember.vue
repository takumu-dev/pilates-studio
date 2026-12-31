<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { ChevronRight, Clock, Search } from '@lucide/vue';
import FormField from '@/components/FormField.vue';
import PageTitle from '@/components/PageTitle.vue';
import PersonAvatar from '@/components/PersonAvatar.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/texts';
import type { Member } from '@/modules/people/types';
import { create, index, members as findMembers } from '@/routes/sales';

defineOptions({
    layout: () => ({
        back: { title: t('sales.sell'), href: index() },
    }),
});

defineProps<{
    search: string;
    members: Member[];
}>();
</script>

<template>
    <Head :title="t('sales.member.title')" />

    <div class="grid w-full max-w-2xl gap-5">
        <PageTitle>{{ t('sales.member.title') }}</PageTitle>
        <Form
            v-bind="findMembers.form()"
            role="search"
            class="flex items-start gap-3"
            :options="{ preserveState: true, replace: true }"
        >
            <FormField
                id="search"
                v-slot="field"
                class="min-w-0 flex-1"
                :label="t('sales.member.search')"
                :help="t('sales.member.search_help')"
            >
                <Input
                    v-focus
                    v-bind="field"
                    type="search"
                    name="search"
                    :default-value="search"
                    maxlength="100"
                    autocomplete="off"
                />
            </FormField>
            <Button type="submit" class="mt-5">
                <Search aria-hidden="true" />{{ t('sales.member.find') }}
            </Button>
        </Form>

        <div>
            <div role="status">
                <p v-if="search !== '' && members.length === 0">
                    {{ t('sales.member.none') }}
                </p>
            </div>
            <ul
                v-if="members.length > 0"
                class="divide-y overflow-hidden rounded-xl border bg-card"
            >
                <li v-for="member in members" :key="member.id">
                    <Link
                        :href="create(member.id)"
                        class="flex items-center gap-3 px-4 py-3 outline-none hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring focus-visible:ring-inset"
                    >
                        <PersonAvatar :name="member.name" />
                        <span class="min-w-0 flex-1 wrap-anywhere">
                            <span class="block font-semibold">{{
                                member.name
                            }}</span>
                            <span class="block text-sm text-muted-foreground">{{
                                member.email
                            }}</span>
                            <span
                                v-if="member.phone"
                                class="block text-sm text-muted-foreground"
                                >{{ member.phone }}</span
                            >
                            <Badge
                                v-if="!member.isEmailConfirmed"
                                variant="warning"
                                class="mt-1"
                            >
                                <Clock aria-hidden="true" />{{
                                    t('sales.member.email_not_confirmed')
                                }}
                            </Badge>
                        </span>
                        <ChevronRight
                            class="size-5 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                    </Link>
                </li>
            </ul>
        </div>
    </div>
</template>
