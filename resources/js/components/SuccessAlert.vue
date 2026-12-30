<script setup lang="ts">
import { CircleCheck } from '@lucide/vue';
import { Alert, AlertTitle } from '@/components/ui/alert';
</script>

<template>
    <Alert variant="success">
        <CircleCheck aria-hidden="true" />
        <AlertTitle><slot /></AlertTitle>
    </Alert>
</template>
