<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <!-- The brand mark is a mask filled with the current text colour, so it follows the theme. -->
    <span
        role="img"
        aria-hidden="true"
        class="inline-block shrink-0 bg-current [mask-image:url(/images/logo-mark.png)] [mask-size:contain] [mask-position:center] [mask-repeat:no-repeat]"
        :class="className"
        v-bind="$attrs"
    />
</template>
