<script setup lang="ts">
import { onMounted, onUnmounted, reactive, ref } from 'vue';

interface Technology {
    name: string;
    slug: string | null;
}

interface TechnologyItem extends Technology {
    key: string;
    icon: {
        currentSlug: string | null;
        hasTriedAlternate: boolean;
        failed: boolean;
    };
}

interface TechnologyCopy {
    key: string;
    duplicate: boolean;
    items: TechnologyItem[];
}

interface TechnologyRow {
    key: string;
    label: string;
    direction: 'left' | 'right';
    copies: TechnologyCopy[];
}

const DEVICON_BASE = 'https://cdn.jsdelivr.net/gh/devicons/devicon/icons/';

const frontendTechnologies: Technology[] = [
    { name: 'Vue.js', slug: 'vuejs/vuejs-original' },
    { name: 'TypeScript', slug: 'typescript/typescript-original' },
    { name: 'Next.js', slug: 'nextjs/nextjs-original' },
    { name: 'JavaScript', slug: 'javascript/javascript-original' },
    { name: 'Tailwind CSS', slug: 'tailwindcss/tailwindcss-plain' },
    { name: 'React', slug: 'react/react-original' },
    { name: 'Vite', slug: 'vitejs/vitejs-original' },
    { name: 'Prettier', slug: 'prettier/prettier-original' },
];

const backendTechnologies: Technology[] = [
    { name: 'Laravel', slug: 'laravel/laravel-plain' },
    { name: 'Node.js', slug: 'nodejs/nodejs-original' },
    { name: 'Python', slug: 'python/python-original' },
    { name: 'Java', slug: 'java/java-original' },
    { name: 'PHP', slug: 'php/php-original' },
    { name: 'MySQL', slug: 'mysql/mysql-original' },
    { name: 'PostgreSQL', slug: 'postgresql/postgresql-original' },
    { name: 'Supabase', slug: 'supabase/supabase-original' },
    { name: 'Laragon', slug: null },
    { name: 'MongoDB', slug: 'mongodb/mongodb-original' },
    { name: 'REST', slug: null },
];

function createCopies(
    technologies: readonly Technology[],
    rowKey: string,
): TechnologyCopy[] {
    return [false, true].map((duplicate, copyIndex) => ({
        key: `${rowKey}-${copyIndex}`,
        duplicate,
        items: technologies.map((technology, itemIndex) => ({
            ...technology,
            key: `${rowKey}-${copyIndex}-${itemIndex}`,
            icon: reactive({
                currentSlug: technology.slug,
                hasTriedAlternate: false,
                failed: technology.slug === null,
            }),
        })),
    }));
}

const rows: TechnologyRow[] = [
    {
        key: 'frontend',
        label: 'Frontend technologies',
        direction: 'right',
        copies: createCopies(frontendTechnologies, 'frontend'),
    },
    {
        key: 'backend',
        label: 'Backend technologies',
        direction: 'left',
        copies: createCopies(backendTechnologies, 'backend'),
    },
];

const stackRows = ref<HTMLElement | null>(null);

let observer: IntersectionObserver | null = null;

function getIconUrl(slug: string): string {
    return `${DEVICON_BASE}${slug}.svg`;
}

function getMonogram(name: string): string {
    return name
        .replace(/\.js$/i, '')
        .split(/[\s/]+/)
        .filter(Boolean)
        .map((word) => word.charAt(0))
        .join('')
        .slice(0, 3)
        .toUpperCase();
}

function handleIconError(event: Event, technology: TechnologyItem): void {
    if (!(event.currentTarget instanceof HTMLImageElement)) {
        return;
    }

    if (technology.icon.failed || !technology.icon.currentSlug) {
        return;
    }

    if (!technology.icon.hasTriedAlternate) {
        const slug = technology.icon.currentSlug;

        technology.icon.hasTriedAlternate = true;
        technology.icon.currentSlug = slug.endsWith('-original')
            ? slug.replace(/-original$/, '-plain')
            : slug.replace(/-plain$/, '-original');

        return;
    }

    technology.icon.failed = true;
}

onMounted(() => {
    if (!stackRows.value) {
        return;
    }

    const rowsToReveal =
        stackRows.value.querySelectorAll<HTMLElement>('.tech-stack__row');

    if (
        window.matchMedia('(prefers-reduced-motion: reduce)').matches ||
        typeof IntersectionObserver === 'undefined'
    ) {
        rowsToReveal.forEach((row) => row.classList.add('is-visible'));

        return;
    }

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

    rowsToReveal.forEach((row) => observer?.observe(row));
});

onUnmounted(() => {
    observer?.disconnect();
});
</script>

<template>
    <section
        id="stack"
        class="tech-stack-section"
        aria-labelledby="tech-stack-title"
    >
        <div class="tech-stack-wrap">
            <div class="tech-stack-section__head">
                <h2 id="tech-stack-title" class="tech-stack-section__title">
                    tech stack
                </h2>
            </div>

            <div ref="stackRows" class="tech-stack">
                <div
                    v-for="row in rows"
                    :key="row.key"
                    class="tech-stack__row"
                    role="group"
                    :aria-label="row.label"
                >
                    <div
                        class="tech-stack__marquee"
                        :class="`tech-stack__marquee--${row.direction}`"
                    >
                        <div class="tech-stack__track">
                            <ul
                                v-for="copy in row.copies"
                                :key="copy.key"
                                class="tech-stack__set"
                                :aria-label="
                                    copy.duplicate ? undefined : row.label
                                "
                                :aria-hidden="copy.duplicate"
                            >
                                <li
                                    v-for="technology in copy.items"
                                    :key="technology.key"
                                    class="tech-stack__chip"
                                >
                                    <span
                                        v-if="
                                            technology.icon.currentSlug &&
                                            !technology.icon.failed
                                        "
                                        class="tech-stack__icon"
                                    >
                                        <img
                                            :src="
                                                getIconUrl(
                                                    technology.icon.currentSlug,
                                                )
                                            "
                                            :alt="`${technology.name} icon`"
                                            width="17"
                                            height="17"
                                            loading="lazy"
                                            decoding="async"
                                            @error="
                                                handleIconError(
                                                    $event,
                                                    technology,
                                                )
                                            "
                                        />
                                    </span>

                                    <span
                                        v-else
                                        class="tech-stack__monogram"
                                        aria-hidden="true"
                                    >
                                        {{ getMonogram(technology.name) }}
                                    </span>

                                    <span class="tech-stack__name">
                                        {{ technology.name }}
                                    </span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
