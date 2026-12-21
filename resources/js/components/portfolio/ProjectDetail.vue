<script setup lang="ts">
import { onMounted, onUnmounted, watch } from 'vue';
import type { PortfolioProject } from '@/types/portfolio';

const props = defineProps<{
    project: PortfolioProject | null;
    open: boolean;
}>();

const emit = defineEmits<{
    close: [];
}>();

function handleKeydown(event: KeyboardEvent) {
    if (event.key === 'Escape' && props.open) {
        emit('close');
    }
}

watch(
    () => props.open,
    (isOpen) => {
        document.body.classList.toggle('no-scroll', isOpen);
    },
);

onMounted(() => {
    document.addEventListener('keydown', handleKeydown);

    if (props.open) {
        document.body.classList.add('no-scroll');
    }
});

onUnmounted(() => {
    document.removeEventListener('keydown', handleKeydown);
    document.body.classList.remove('no-scroll');
});
</script>

<template>
    <section
        class="detail"
        :class="{ 'is-open': open }"
        :aria-hidden="!open"
        :inert="!open"
        aria-label="Project details"
    >
        <div class="detail__bar">
            <span class="eyebrow">Project</span>

            <button
                class="detail__close"
                type="button"
                aria-label="Close project"
                @click="emit('close')"
            >
                Close ✕
            </button>
        </div>

        <div v-if="project" class="detail__content">
            <header class="detail__head wrap">
                <div class="eyebrow">
                    {{ project.category }}
                </div>

                <h1 class="detail__title">
                    {{ project.title }}
                </h1>

                <div class="detail__sub">
                    {{ project.category }}
                    <template v-if="project.year">
                        · {{ project.year }}
                    </template>
                </div>

                <p class="detail__intro">
                    {{ project.description }}
                </p>
            </header>

            <div class="detail__body wrap">
                <div class="detail__gallery">
                    <div
                        v-for="image in project.images"
                        :key="image.id"
                        class="detail__gallery-item"
                    >
                        <img
                            :src="image.url"
                            :alt="`${project.title} project image`"
                            loading="lazy"
                        />
                    </div>
                </div>

                <dl class="detail__facts">
                    <div class="detail__fact">
                        <dt>Role</dt>
                        <dd>{{ project.role || '—' }}</dd>
                    </div>

                    <div class="detail__fact">
                        <dt>Tools</dt>
                        <dd>
                            {{
                                project.tools.length
                                    ? project.tools.join(', ')
                                    : '—'
                            }}
                        </dd>
                    </div>

                    <div class="detail__fact">
                        <dt>Year</dt>
                        <dd>{{ project.year || '—' }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </section>
</template>
