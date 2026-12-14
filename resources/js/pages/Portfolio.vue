<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { PortfolioProject } from '@/types/portfolio';
import Navigation from '@/components/portfolio/Navigation.vue';
import Hero from '@/components/portfolio/Hero.vue';
import Work from '@/components/portfolio/Work.vue';

defineProps<{
    projects: PortfolioProject[];
}>();
</script>

<template>
    <Head title="Shnfolio" />

    <Navigation />

    <main>
        <Hero />
        <Work :projects="projects" />
    </main>
</template>
