<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { PortfolioProject } from '@/types/portfolio';

defineProps<{
    projects: PortfolioProject[];
}>();
</script>

<template>
    <Head title="Shnfolio" />

    <main class="p-8">
        <h1 class="mb-4 text-xl font-semibold">
            Temporary data check: published projects
        </h1>

        <ul class="space-y-4">
            <li
                v-for="project in projects"
                :key="project.id"
                class="flex items-center gap-4"
            >
                <img
                    v-if="project.cover_image"
                    :src="project.cover_image"
                    :alt="project.title"
                    class="h-20 w-20 rounded object-cover"
                />
                <span>
                    {{ project.title }} ({{ project.category }}):
                    {{ project.images.length }} gallery images
                </span>
            </li>
        </ul>
    </main>
</template>
