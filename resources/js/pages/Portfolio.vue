<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { PortfolioExpertise, PortfolioProject } from '@/types/portfolio';

import Navigation from '@/components/portfolio/Navigation.vue';
import Hero from '@/components/portfolio/Hero.vue';
import Work from '@/components/portfolio/Work.vue';
import About from '@/components/portfolio/About.vue';
import Expertise from '@/components/portfolio/Expertise.vue';
import TechStack from '@/components/portfolio/TechStack.vue';
import GitHubActivity from '@/components/portfolio/GitHubActivity.vue';
import Contact from '@/components/portfolio/Contact.vue';

defineProps<{
    projects: PortfolioProject[];
    expertises: PortfolioExpertise[];
}>();
</script>

<template>
    <Head title="Shnfolio" />

    <Navigation />

    <main>
        <Hero />
        <Work :projects="projects" />
        <About />
        <Expertise :expertises="expertises" />
        <TechStack />
        <GitHubActivity />
        <Contact />
    </main>
</template>
