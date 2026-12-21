<script setup lang="ts">
import { computed, ref } from 'vue';
import type { PortfolioProject } from '@/types/portfolio';

import ProjectFolder from '@/components/portfolio/ProjectFolder.vue';
import ProjectGrid from '@/components/portfolio/ProjectGrid.vue';
import PhotographyCoverflow from '@/components/portfolio/PhotographyCoverflow.vue';
import ProjectDetail from '@/components/portfolio/ProjectDetail.vue';

const props = defineProps<{
    projects: PortfolioProject[];
}>();

const categories = [
    { key: 'all', label: 'All' },
    { key: 'web', label: 'Web' },
    { key: 'motion', label: 'Motion' },
    { key: 'photography', label: 'Photography' },
] as const;

type CategoryKey = (typeof categories)[number]['key'];

const activeCategory = ref<CategoryKey>('all');
const selectedProject = ref<PortfolioProject | null>(null);

const filteredProjects = computed(() => {
    if (activeCategory.value === 'all') {
        return props.projects;
    }

    return props.projects.filter(
        (project) => project.category === activeCategory.value,
    );
});

const photographyProject = computed(
    () =>
        props.projects.find((project) => project.category === 'photography') ??
        null,
);

function openProject(project: PortfolioProject) {
    selectedProject.value = project;
}

function closeProject() {
    selectedProject.value = null;
}
</script>

<template>
    <section id="work" class="work-section">
        <div class="work-wrap">
            <div class="work-section__head">
                <h2 class="work-section__title">my works</h2>

                <div
                    class="work-filters"
                    role="group"
                    aria-label="Filter projects by category"
                >
                    <button
                        v-for="category in categories"
                        :key="category.key"
                        type="button"
                        class="work-filter"
                        :class="{
                            'is-active': activeCategory === category.key,
                        }"
                        :aria-pressed="activeCategory === category.key"
                        @click="activeCategory = category.key"
                    >
                        {{ category.label }}
                    </button>
                </div>
            </div>

            <div
                class="work-gallery"
                :class="`work-gallery--${activeCategory}`"
            >
                <template v-if="activeCategory === 'all'">
                    <ProjectFolder
                        v-for="(project, index) in filteredProjects"
                        :key="project.id"
                        :project="project"
                        :index="index"
                        @select="openProject"
                    />
                </template>

                <PhotographyCoverflow
                    v-else-if="
                        activeCategory === 'photography' && photographyProject
                    "
                    :project="photographyProject"
                    @select="openProject"
                />

                <ProjectGrid
                    v-else
                    :projects="filteredProjects"
                    @select="openProject"
                />

                <p
                    v-if="filteredProjects.length === 0"
                    class="work-gallery__empty"
                >
                    No projects in this category yet.
                </p>
            </div>

            <p class="work-section__note">
                more projects will be added soon...
            </p>
        </div>

        <ProjectDetail
            :project="selectedProject"
            :open="selectedProject !== null"
            @close="closeProject"
        />
        <svg class="work-svg-defs" aria-hidden="true" width="0" height="0">
            <defs>
                <clipPath
                    id="folder-flap-clip"
                    clipPathUnits="objectBoundingBox"
                >
                    <path
                        d="M0 0.10373C0 0.046443 0.034867 0 0.077882 0H0.423938C0.445684 0 0.466395 0.012039 0.481073 0.03322L0.554766 0.139146C0.569508 0.160411 0.590219 0.172449 0.611888 0.172449H0.922118C0.965131 0.172449 1 0.218893 1 0.276218V0.896266C1 0.953971 0.965131 1 0.922118 1H0.077882C0.034867 1 0 0.953971 0 0.896266V0.103734Z"
                    />
                </clipPath>
            </defs>
        </svg>
    </section>
</template>
