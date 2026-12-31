<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Copy, Download } from '@lucide/vue';
import { useClipboard } from '@vueuse/core';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/texts';
import { schedule } from '@/routes';

defineOptions({
    layout: () => ({
        title: t('people.recovery_codes.title'),
        description: t('people.recovery_codes.description'),
    }),
});

const props = defineProps<{
    codes: string[];
}>();

const { copy, copied, isSupported } = useClipboard();
const text = computed(() => props.codes.join('\n'));
const file = computed(
    () => `data:text/plain;charset=utf-8,${encodeURIComponent(text.value)}`,
);
</script>

<template>
    <Head :title="t('people.recovery_codes.title')" />

    <ul
        class="grid gap-x-4 gap-y-2 rounded-xl border bg-card p-4 font-semibold tabular-nums min-[400px]:grid-cols-2"
    >
        <li v-for="code in codes" :key="code" class="wrap-anywhere">
            {{ code }}
        </li>
    </ul>
    <div class="flex gap-3">
        <!-- A browser permits a copy only with HTTPS. -->
        <Button
            v-if="isSupported"
            variant="outline"
            class="flex-1"
            @click="copy(text)"
        >
            <Copy aria-hidden="true" />
            <span aria-live="polite">{{
                copied
                    ? t('people.recovery_codes.copied')
                    : t('people.recovery_codes.copy')
            }}</span>
        </Button>
        <Button variant="outline" class="flex-1" as-child>
            <a :href="file" download="recovery-codes.txt">
                <Download aria-hidden="true" />{{
                    t('people.recovery_codes.download')
                }}
            </a>
        </Button>
    </div>
    <Button as-child>
        <Link :href="schedule()">{{ t('people.recovery_codes.done') }}</Link>
    </Button>
</template>
