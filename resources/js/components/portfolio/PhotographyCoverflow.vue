
<script setup lang="ts">
import {computed, onUnmounted,ref,type CSSProperties,} from 'vue';
import type { PortfolioProject } from '@/types/portfolio';

const props = defineProps<{
    project: PortfolioProject;
}>();

const active = ref(0);
const locked = ref(false);

let unlockTimer: ReturnType<typeof setTimeout> | undefined;

const slides = computed(() => props.project.images);

const maxVisible = 2;
const scaleStep = 0.16;
const depth = 240;
const tilt = 12;
const sideTilt = 8;
const gap = 5;
const dim = 0.4;

function getRelativePosition(index: number): number {
    const n = slides.value.length;

    if (n === 0) return 0;

    let rel = index - active.value;

    if (rel > n / 2) {
        rel -= n;
    }

    if (rel < -n / 2) {
        rel += n;
    }

    return rel;
}

function getCardStyle(index: number): CSSProperties {
    const rel = getRelativePosition(index);
    const ax = Math.abs(rel);
    const isActive = rel === 0;
    const visible = ax <= maxVisible;

    const scale = Math.max(0.4, 1 - ax * scaleStep);
    const tx = rel * (gap * 30);
    const tz = -ax * depth;
    const ry = -rel * tilt;
    const rz = rel * sideTilt;

    return {
        transform: `
            translate(-50%, -50%)
            translateX(${tx}px)
            translateZ(${tz}px)
            rotateY(${ry}deg)
            rotateZ(${rz}deg)
            scale(${scale})
        `,
        opacity: visible ? 1 : 0,
        pointerEvents: visible ? 'auto' : 'none',
        cursor: isActive ? 'default' : 'pointer',
    };
}

function lock() {
    locked.value = true;

    if (unlockTimer) {
        clearTimeout(unlockTimer);
    }

    unlockTimer = setTimeout(() => {
        locked.value = false;
    }, 600);
}

function step(direction: number) {
    if (locked.value || slides.value.length === 0) return;

    lock();

    const n = slides.value.length;

    active.value = ((active.value + direction) % n + n) % n;
}

function handleCardClick(index: number) {
    if (locked.value || slides.value.length === 0) return;

    lock();

    const n = slides.value.length;

    active.value =
        index === active.value
            ? (active.value + 1) % n
            : index;
}

function handleKeydown(event: KeyboardEvent) {
    if (event.key === 'ArrowRight') {
        event.preventDefault();
        step(1);
    } else if (event.key === 'ArrowLeft') {
        event.preventDefault();
        step(-1);
    }
}

onUnmounted(() => {
    if (unlockTimer) {
        clearTimeout(unlockTimer);
    }
});
</script>

<template>
    <div class="work-grid--coverflow">
        <div
            class="coverflow-stage"
            tabindex="0"
            role="group"
            aria-roledescription="carousel"
            :aria-label="`${project.title} photography gallery`"
            @keydown="handleKeydown"
        >
            <div class="coverflow-track">
                <button
                    v-for="(slide, index) in slides"
                    :key="slide.id"
                    type="button"
                    class="coverflow-card"
                    :style="getCardStyle(index)"
                    :aria-label="`Show photograph ${index + 1} of ${slides.length}`"
                    :aria-current="index === active ? 'true' : undefined"
                    @click="handleCardClick(index)"
                >
                    <img
                        :src="slide.url"
                        :alt="`${project.title} photograph ${index + 1}`"
                        draggable="false"
                        loading="lazy"
                    />

                    <span class="coverflow-card__scrim"></span>
                    <span class="coverflow-card__title">
                        {{ index === active ? project.title : '' }}
                    </span>
                    <span class="coverflow-card__dim"></span>
                </button>
            </div>
        </div>

        <p class="coverflow-hint">
            Click a photo, or use ← →
        </p>
    </div>
</template>
