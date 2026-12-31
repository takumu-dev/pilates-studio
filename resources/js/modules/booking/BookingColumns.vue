<!-- The page at the left and the next step at the right. On a phone, the next step stays at the bottom. -->
<template>
    <div
        class="flex w-full flex-1 flex-col gap-4 lg:grid lg:flex-none lg:grid-cols-[minmax(0,1fr)_minmax(18rem,22rem)] lg:items-start lg:gap-8 lg:pb-8"
    >
        <div class="grid grid-cols-1 gap-4"><slot /></div>
        <aside
            class="sticky bottom-0 z-10 -mx-4 mt-auto grid gap-3 rounded-t-xl bg-card px-4 pt-5 pb-4 shadow-sheet md:max-lg:-mx-6 md:max-lg:px-6 lg:top-6 lg:bottom-auto lg:mx-0 lg:-mt-10 lg:rounded-xl lg:border lg:p-5 lg:shadow-none"
        >
            <slot name="next" />
        </aside>
    </div>
</template>
