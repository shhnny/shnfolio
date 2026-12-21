<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';
import type { CSSProperties } from 'vue';
import type { PortfolioExpertise } from '@/types/portfolio';

defineProps<{
    expertises: PortfolioExpertise[];
}>();

const expertiseList = ref<HTMLElement | null>(null);

let observer: IntersectionObserver | null = null;

onMounted(() => {
    if (!expertiseList.value) return;

    const items = expertiseList.value.querySelectorAll('li');

    observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer?.unobserve(entry.target);
                }
            });
        },
        {
            threshold: 0.25,
        },
    );

    items.forEach((item) => observer?.observe(item));
});

onUnmounted(() => {
    observer?.disconnect();
});
</script>

<template>
    <section id="expertise" class="expertise-section">
        <div class="expertise-wrap">
            <div class="expertise-section__head">
                <h2 class="expertise-section__title">expertise</h2>
            </div>

            <ul
                v-if="expertises.length"
                ref="expertiseList"
                class="expertise-list"
            >
                <li
                    v-for="(expertise, index) in expertises"
                    :key="expertise.id"
                    :style="
                        {
                            '--skill': `${expertise.percentage}%`,
                            '--stagger': `${index * 100}ms`,
                        } as CSSProperties
                    "
                >
                    <span class="num">
                        {{ String(index + 1).padStart(2, '0') }}
                    </span>

                    <span class="name">{{ expertise.name }}</span>

                    <div
                        class="skill-meter"
                        :aria-label="`${expertise.percentage} percent`"
                    >
                        <span class="skill-track">
                            <span class="skill-fill"></span>
                            <span class="skill-point"></span>
                        </span>
                    </div>

                    <span class="skill-percent">
                        {{ expertise.percentage }}%
                    </span>
                </li>
            </ul>
        </div>
    </section>
</template>
