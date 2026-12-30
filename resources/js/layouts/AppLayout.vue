<script setup lang="ts">
import MemberLayout from '@/layouts/MemberLayout.vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { useAccess } from '@/modules/people/useAccess';
import type { NavItem } from '@/types';

defineProps<{
    /** The page that this page belongs to. On a phone, this page then has no menu. */
    back?: NavItem;
}>();

const { isStaff } = useAccess();
</script>

<!-- The staff has a side menu. Members and instructors have the layout for a phone. -->
<template>
    <component :is="isStaff ? StaffLayout : MemberLayout" :back="back">
        <slot />
    </component>
</template>
