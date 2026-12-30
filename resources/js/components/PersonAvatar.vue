<script setup lang="ts">
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { getInitials } from '@/lib/initials';

defineProps<{
    name: string;
}>();
</script>

<template>
    <!-- The name is always next to the avatar. -->
    <Avatar aria-hidden="true">
        <AvatarFallback>{{ getInitials(name) }}</AvatarFallback>
    </Avatar>
</template>
