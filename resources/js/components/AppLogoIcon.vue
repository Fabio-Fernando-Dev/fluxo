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
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 48 44"
        :class="className"
        v-bind="$attrs"
    >
        <defs>
            <linearGradient id="fluxo-purple" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#8b5cf6" />
                <stop offset="1" stop-color="#7c3aed" />
            </linearGradient>
            <linearGradient id="fluxo-cyan" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#22d3ee" />
                <stop offset="1" stop-color="#0ea5e9" />
            </linearGradient>
            <linearGradient id="fluxo-pink" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#f43f8e" />
                <stop offset="1" stop-color="#ec4899" />
            </linearGradient>
        </defs>
        <g transform="translate(0 4) skewY(-8)">
            <rect
                x="3"
                y="12"
                width="13"
                height="26"
                rx="3"
                fill="url(#fluxo-purple)"
            />
            <rect
                x="17"
                y="4"
                width="13"
                height="32"
                rx="3"
                fill="url(#fluxo-cyan)"
            />
            <rect
                x="31"
                y="10"
                width="12"
                height="22"
                rx="3"
                fill="url(#fluxo-pink)"
            />
            <path
                d="M5 35 C 10 26, 20 28, 28 26 C 34 24.5, 39 22, 42 15 C 41 22, 36 27, 29 29.5 C 21 32, 12 30, 5 35 Z"
                fill="#ffffff"
            />
        </g>
    </svg>
</template>
