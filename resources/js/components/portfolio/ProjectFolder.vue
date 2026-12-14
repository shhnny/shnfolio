<script setup lang="ts">
import { onUnmounted, ref } from 'vue';
import type { PortfolioProject } from '@/types/portfolio';

const props = defineProps<{
    project: PortfolioProject;
    index: number;
}>();

const emit = defineEmits<{
    select: [project: PortfolioProject];
}>();

const isOpen = ref(false);

let openTimer: ReturnType<typeof setTimeout> | undefined;

const categoryLabels: Record<string, string> = {
    web: 'Web',
    motion: 'Motion',
    photography: 'Photography',
    uiux: 'UI/UX',
    graphic: 'Graphic',
};

const previewImages = [
    props.project.images[0]?.url ?? props.project.cover_image,
    props.project.images[1]?.url ?? props.project.cover_image,
    props.project.images[2]?.url ?? props.project.cover_image,
];

function openFolder() {
    if (isOpen.value) return;

    isOpen.value = true;

    openTimer = setTimeout(() => {
        emit('select', props.project);
    }, 520);
}

onUnmounted(() => {
    if (openTimer) {
        clearTimeout(openTimer);
    }
});
</script>

<template>
    <article
        class="project-folder"
        :class="{ 'is-open': isOpen }"
    >
        <button
            class="project-folder__button"
            type="button"
            :aria-label="`Open ${project.title}`"
            @click="openFolder"
        >
            <span class="project-folder__scene">
                <span class="project-folder__back"></span>

                <span class="project-folder__cards">
                    <span
                        v-for="(image, cardIndex) in previewImages"
                        :key="cardIndex"
                        class="project-folder__card"
                        :class="`project-folder__card--${cardIndex + 1}`"
                    >
                        <img
                            v-if="image"
                            :src="image"
                            alt=""
                            loading="lazy"
                        />
                    </span>
                </span>

                <span class="project-folder__flap"></span>
            </span>

            <span class="project-folder__meta">
                <span class="project-folder__index">
                    {{ String(index + 1).padStart(2, '0') }}
                </span>

                <span class="project-folder__category">
                    {{ categoryLabels[project.category] ?? project.category }}
                </span>

                <strong class="project-folder__title">
                    {{ project.title }}
                </strong>
            </span>
        </button>
    </article>
</template>
