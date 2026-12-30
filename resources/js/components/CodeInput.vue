<script setup lang="ts">
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';

const code = defineModel<string>({ required: true });
</script>

<!-- Six boxes for a code of the authenticator app. -->
<template>
    <InputOTP v-model="code" :maxlength="6" class="w-full" autofocus>
        <InputOTPGroup>
            <InputOTPSlot v-for="index in 6" :key="index" :index="index - 1" />
        </InputOTPGroup>
    </InputOTP>
</template>
