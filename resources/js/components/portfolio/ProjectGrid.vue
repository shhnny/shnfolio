<script setup lang="ts">
import type { PortfolioProject } from '@/types/portfolio';

defineProps<{
    projects: PortfolioProject[];
}>();

const emit = defineEmits<{
    select: [project: PortfolioProject];
}>();

const categoryLabels: Record<string, string> = {
    web: 'Web',
    motion: 'Motion',
    photography: 'Photography',
    uiux: 'UI/UX',
    graphic: 'Graphic',
};
</script>

<template>
    <div class="work-grid">
        <button
            v-for="(project, index) in projects"
            :key="project.id"
            type="button"
            class="work-item"
            :aria-label="`View project: ${project.title}`"
            @click="emit('select', project)"
        >
            <span class="work-item__index">
                {{ String(index + 1).padStart(2, '0') }}
            </span>

            <span class="ph-image">
                <img
                    v-if="project.cover_image"
                    :src="project.cover_image"
                    :alt="project.title"
                    loading="lazy"
                />
                <span v-else>No image</span>
            </span>

            <span class="work-item__meta">
                <strong class="work-item__title">
                    {{ project.title }}
                </strong>

                <span class="work-item__tag">
                    {{ categoryLabels[project.category] ?? project.category }}
                </span>
            </span>
        </button>
    </div>
</template>
