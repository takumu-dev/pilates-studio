<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Mail, TriangleAlert } from '@lucide/vue';
import { computed } from 'vue';
import PageTitle from '@/components/PageTitle.vue';
import PersonAvatar from '@/components/PersonAvatar.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { languages } from '@/lib/languages';
import { localDate } from '@/lib/localTime';
import { t } from '@/lib/texts';
import type { Member, MemberAccount } from '@/modules/people/types';
import type { Location } from '@/modules/places/types';
import { index, invite } from '@/routes/members';

defineOptions({
    layout: () => ({
        back: { title: t('people.members.title'), href: index() },
    }),
});

const props = defineProps<{
    member: Member;
    account: MemberAccount;
    locations: Location[];
}>();

const home = computed(() =>
    props.locations.find(({ id }) => id === props.member.homeLocationId),
);
const firstName = computed(() => props.member.name.split(' ')[0] ?? '');

function day(time: string | null): string {
    const location = home.value ?? props.locations[0];

    return time === null
        ? t('people.members.no_consent')
        : localDate(time, location?.timeZone ?? 'UTC');
}
</script>

<template>
    <Head :title="member.name" />

    <div class="grid max-w-[620px] gap-5">
        <header class="flex items-center gap-4">
            <PersonAvatar
                :name="member.name"
                class="size-14 [&_[data-slot=avatar-fallback]]:text-lg"
            />
            <div class="min-w-0 wrap-anywhere">
                <PageTitle>{{ member.name }}</PageTitle>
                <p class="text-muted-foreground">
                    {{ member.email }}<br />
                    {{ [member.phone, home?.name].filter(Boolean).join(' · ') }}
                </p>
            </div>
        </header>

        <div v-if="!member.isEmailConfirmed" class="grid gap-3">
            <Alert variant="warning">
                <TriangleAlert aria-hidden="true" />
                <AlertTitle>{{ t('people.members.not_confirmed') }}</AlertTitle>
                <AlertDescription class="wrap-anywhere">{{
                    account.isInvited
                        ? t('people.members.invited_text', { name: firstName })
                        : t('people.members.not_confirmed_text', {
                              name: firstName,
                          })
                }}</AlertDescription>
            </Alert>
            <Button
                variant="outline"
                size="sm"
                class="justify-self-start"
                as-child
            >
                <Link :href="invite(member.id)" as="button" preserve-scroll>
                    <Mail aria-hidden="true" />
                    {{
                        account.isInvited
                            ? t('people.members.invite_again')
                            : t('people.members.check_again')
                    }}
                </Link>
            </Button>
        </div>

        <section class="grid gap-3 rounded-xl border bg-card p-4 lg:p-5">
            <h2 class="text-lg font-bold">{{ t('people.members.data') }}</h2>
            <dl class="grid gap-3 text-md">
                <div
                    v-for="{ name, value } in [
                        {
                            name: t('people.members.email_language'),
                            value: languages.find(
                                ({ value }) => value === account.language,
                            )?.name,
                        },
                        {
                            name: t('auth.email'),
                            value: member.isEmailConfirmed
                                ? t('people.members.confirmed')
                                : t('people.members.not_confirmed'),
                        },
                        {
                            name: t('people.members.consent'),
                            value: day(account.consentAt),
                        },
                        {
                            name: t('people.members.since'),
                            value: day(account.memberSince),
                        },
                    ]"
                    :key="name"
                    class="flex flex-wrap justify-between gap-x-4"
                >
                    <dt class="text-muted-foreground">{{ name }}</dt>
                    <dd class="font-semibold">{{ value }}</dd>
                </div>
            </dl>
        </section>
    </div>
</template>
