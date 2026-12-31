<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Search, UserPlus, X } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import PageTitle from '@/components/PageTitle.vue';
import PersonAvatar from '@/components/PersonAvatar.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/texts';
import CreditCount from '@/modules/credits/CreditCount.vue';
import type { MemberCredits } from '@/modules/credits/types';
import type { Member } from '@/modules/people/types';
import type { Location } from '@/modules/places/types';
import { create, index, show } from '@/routes/members';
import { create as sell } from '@/routes/sales';

const props = defineProps<{
    search: string;
    members: Member[];
    hasMore: boolean;
    /** The credits for each number of a member. */
    credits: Record<number, MemberCredits[]>;
    locations: Location[];
}>();

const text = ref(props.search);
let timer: number | undefined;

function find() {
    router.get(index.url(), text.value.trim() ? { search: text.value } : {}, {
        only: ['search', 'members', 'hasMore', 'credits'],
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

watch(text, () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(find, 250);
});
// The user opened a different page. A late search must not come back to this one.
onBeforeUnmount(
    router.on('start', () => {
        window.clearTimeout(timer);
    }),
);

/** The search text with capital letters, when it can be a name. */
const newName = computed(() =>
    /^[\p{L}\p{M}' .-]+$/u.test(props.search)
        ? props.search.replace(/(?<![\p{L}\p{M}'])\p{L}/gu, (letter) =>
              letter.toLocaleUpperCase(),
          )
        : '',
);

function contact(member: Member): string {
    const home = props.locations.find(({ id }) => id === member.homeLocationId);

    return [member.phone, home?.name].filter(Boolean).join(' · ');
}
</script>

<template>
    <Head :title="t('people.members.title')" />

    <div class="grid gap-4">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <PageTitle>{{ t('people.members.title') }}</PageTitle>
            <Button variant="outline" as-child>
                <Link :href="create()">
                    <UserPlus aria-hidden="true" />{{ t('people.members.add') }}
                </Link>
            </Button>
        </header>

        <div role="search" class="relative">
            <Search
                class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-primary"
                aria-hidden="true"
            />
            <Input
                v-model="text"
                name="search"
                autocomplete="off"
                enterkeyhint="search"
                maxlength="255"
                class="rounded-full px-12"
                :aria-label="t('people.members.search')"
                :placeholder="t('people.members.search')"
            />
            <button
                v-if="text"
                type="button"
                class="absolute inset-y-0 right-0 flex items-center rounded-full px-4 outline-none focus-visible:ring-[3px] focus-visible:ring-ring"
                :aria-label="t('people.members.clear')"
                @click="text = ''"
            >
                <X class="size-5" aria-hidden="true" />
            </button>
        </div>

        <p
            role="status"
            class="text-md text-muted-foreground"
            :class="{ 'sr-only': members.length === 0 }"
        >
            {{
                hasMore
                    ? t('people.members.first', { count: members.length })
                    : t('people.members.found', { count: members.length })
            }}
        </p>
        <ul
            v-if="members.length > 0"
            class="divide-y overflow-hidden rounded-xl border bg-card"
        >
            <li
                v-for="member in members"
                :key="member.id"
                class="grid items-center md:grid-cols-[minmax(0,1fr)_auto]"
            >
                <Link
                    :href="show(member.id)"
                    class="flex items-center gap-3 px-4 py-3 outline-none hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring focus-visible:ring-inset"
                >
                    <PersonAvatar :name="member.name" />
                    <span class="min-w-0 wrap-anywhere">
                        <span class="block font-semibold">{{
                            member.name
                        }}</span>
                        <span class="block text-sm text-muted-foreground">{{
                            member.email
                        }}</span>
                        <span class="block text-sm text-muted-foreground">{{
                            contact(member)
                        }}</span>
                    </span>
                </Link>
                <div
                    class="flex items-center justify-between gap-5 px-4 max-md:pb-3"
                >
                    <CreditCount
                        :credits="credits[member.id] ?? []"
                        class="md:w-36"
                    />
                    <Button variant="outline" size="sm" as-child>
                        <Link
                            :href="sell(member.id)"
                            :aria-label="
                                t('sales.sale.title', { name: member.name })
                            "
                            >{{ t('sales.sell') }}</Link
                        >
                    </Button>
                </div>
            </li>
        </ul>
        <section
            v-else
            class="grid justify-items-center gap-2 rounded-xl border bg-card px-4 py-10 text-center"
        >
            <template v-if="search">
                <h2 class="text-lg font-bold wrap-anywhere">
                    {{ t('people.members.not_found', { search }) }}
                </h2>
                <p class="text-muted-foreground">
                    {{ t('people.members.not_found_help') }}
                </p>
            </template>
            <h2 v-else class="text-lg font-bold">
                {{ t('people.members.nobody') }}
            </h2>
            <Button v-if="newName" class="mt-2 max-w-full" as-child>
                <Link :href="create({ query: { name: newName } })">
                    <UserPlus aria-hidden="true" />
                    <span class="truncate">{{
                        t('people.members.add_name', { name: newName })
                    }}</span>
                </Link>
            </Button>
        </section>
    </div>
</template>
