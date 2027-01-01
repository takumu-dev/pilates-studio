<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronRight, Ticket } from '@lucide/vue';
import EmptyState from '@/components/EmptyState.vue';
import PageTitle from '@/components/PageTitle.vue';
import { dayText } from '@/lib/localTime';
import { t } from '@/lib/texts';
import CreditHeader from '@/modules/credits/CreditHeader.vue';
import { countCredits } from '@/modules/credits/describe';
import type { MemberCredits } from '@/modules/credits/types';
import type { Location } from '@/modules/places/types';
import { index as invoices } from '@/routes/invoices';

defineProps<{
    credits: MemberCredits[];
    locations: Location[];
}>();
</script>

<template>
    <Head :title="t('credits.mine')" />

    <div class="grid gap-5 pb-8">
        <PageTitle>{{ t('credits.mine') }}</PageTitle>

        <EmptyState
            v-if="credits.length === 0"
            :icon="Ticket"
            :title="t('credits.none')"
            :text="t('credits.none_mine')"
        />
        <template v-else>
            <ul class="grid max-w-lg grid-cols-2 gap-3">
                <li
                    class="rounded-xl bg-primary px-4 py-3 text-primary-foreground"
                >
                    <strong class="block text-2xl">{{
                        countCredits(credits, 'group')
                    }}</strong>
                    {{ t('credits.group') }}
                </li>
                <li class="rounded-xl bg-accent px-4 py-3 text-primary">
                    <strong class="block text-2xl">{{
                        countCredits(credits, 'private')
                    }}</strong>
                    {{ t('credits.private') }}
                </li>
            </ul>

            <section class="grid gap-3">
                <h2 class="text-lg font-bold">
                    {{ t('credits.purchases') }}
                </h2>
                <ul
                    class="grid items-start gap-3 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <li
                        v-for="batch in credits"
                        :key="batch.id"
                        class="grid gap-3 rounded-xl border bg-card p-4 wrap-anywhere"
                    >
                        <CreditHeader :credits="batch" :locations="locations" />
                        <div class="flex items-end justify-between gap-3">
                            <p class="text-md text-muted-foreground">
                                <strong class="text-2xl text-primary">{{
                                    batch.left
                                }}</strong>
                                {{
                                    t('credits.left_of', { added: batch.added })
                                }}
                            </p>
                            <p class="text-right text-sm text-muted-foreground">
                                {{ t('credits.valid_until') }}
                                <strong
                                    class="block font-semibold text-foreground"
                                    >{{ dayText(batch.lastValidOn) }}</strong
                                >
                            </p>
                        </div>
                    </li>
                </ul>
            </section>
        </template>

        <Link
            :href="invoices()"
            class="flex min-h-11 items-center justify-between gap-1 font-semibold text-primary outline-none hover:underline focus-visible:ring-[3px] focus-visible:ring-ring sm:justify-self-start"
        >
            {{ t('sales.invoice.mine') }}
            <ChevronRight class="size-5" aria-hidden="true" />
        </Link>
    </div>
</template>
