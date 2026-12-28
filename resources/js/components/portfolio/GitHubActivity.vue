<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';
import { activity as githubActivity } from '@/routes/github';

type ContributionIntensity = 0 | 1 | 2 | 3 | 4;
type ActivityStatus = 'loading' | 'ready' | 'empty' | 'error';

interface ContributionDay {
    date: string;
    count: number;
    intensity: ContributionIntensity;
}

interface GitHubActivityData {
    contributions: ContributionDay[][];
    total: number;
}

const API_URL = githubActivity.url();
const activity = ref<GitHubActivityData | null>(null);
const status = ref<ActivityStatus>('loading');
const controller = new AbortController();

function isRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function isUnknownArray(value: unknown): value is unknown[] {
    return Array.isArray(value);
}

function isValidDate(value: unknown): value is string {
    if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) {
        return false;
    }

    const date = new Date(`${value}T00:00:00Z`);

    return (
        Number.isFinite(date.getTime()) &&
        date.toISOString().slice(0, 10) === value
    );
}

function parseIntensity(value: unknown): ContributionIntensity | null {
    switch (value) {
        case 0:
        case '0':
            return 0;
        case 1:
        case '1':
            return 1;
        case 2:
        case '2':
            return 2;
        case 3:
        case '3':
            return 3;
        case 4:
        case '4':
            return 4;
        default:
            return null;
    }
}

function parseContributionDay(value: unknown): ContributionDay | null {
    if (
        !isRecord(value) ||
        !isValidDate(value.date) ||
        typeof value.count !== 'number' ||
        !Number.isSafeInteger(value.count) ||
        value.count < 0
    ) {
        return null;
    }

    const intensity = parseIntensity(value.intensity);

    if (intensity === null) {
        return null;
    }

    return {
        date: value.date,
        count: value.count,
        intensity,
    };
}

function parseActivityResponse(value: unknown): GitHubActivityData | null {
    if (
        !isRecord(value) ||
        !Number.isSafeInteger(value.total) ||
        typeof value.total !== 'number' ||
        value.total < 0 ||
        !isUnknownArray(value.contributions) ||
        value.contributions.length > 54
    ) {
        return null;
    }

    const contributions: ContributionDay[][] = [];

    for (const [weekIndex, rawWeek] of value.contributions.entries()) {
        if (
            !isUnknownArray(rawWeek) ||
            rawWeek.length < 1 ||
            rawWeek.length > 7 ||
            (weekIndex < value.contributions.length - 1 && rawWeek.length !== 7)
        ) {
            return null;
        }

        const week: ContributionDay[] = [];

        for (const rawDay of rawWeek) {
            const day = parseContributionDay(rawDay);

            if (!day) {
                return null;
            }

            week.push(day);
        }

        contributions.push(week);
    }

    return {
        contributions,
        total: value.total,
    };
}

async function loadActivity(): Promise<void> {
    try {
        const response = await fetch(API_URL, {
            headers: {
                Accept: 'application/json',
            },
            signal: controller.signal,
        });

        if (!response.ok) {
            status.value = 'error';

            return;
        }

        const payload: unknown = await response.json();
        const parsedActivity = parseActivityResponse(payload);

        if (!parsedActivity) {
            status.value = 'error';

            return;
        }

        activity.value = parsedActivity;
        status.value = parsedActivity.contributions.length ? 'ready' : 'empty';
    } catch {
        if (!controller.signal.aborted) {
            status.value = 'error';
        }
    }
}

function getContributionLabel(day: ContributionDay): string {
    const date = new Date(`${day.date}T00:00:00Z`);
    const readableDate = new Intl.DateTimeFormat(undefined, {
        day: 'numeric',
        month: 'long',
        timeZone: 'UTC',
        year: 'numeric',
    }).format(date);
    const contributionText =
        day.count === 1 ? '1 contribution' : `${day.count} contributions`;

    return `${readableDate} — ${contributionText}`;
}

onMounted(() => {
    void loadActivity();
});

onUnmounted(() => {
    controller.abort();
});
</script>

<template>
    <section
        id="github-activity"
        class="github-activity-section"
        aria-labelledby="github-activity-title"
    >
        <div class="github-activity-wrap">
            <div class="github-activity-section__head">
                <h2
                    id="github-activity-title"
                    class="github-activity-section__title"
                >
                    github activity
                </h2>
            </div>

            <article
                class="github-activity__card"
                aria-label="GitHub contributions for @shhnny"
            >
                <header class="github-activity__header">
                    <span class="github-activity__username">@shhnny</span>
                    <a
                        class="github-activity__link"
                        href="https://github.com/shhnny"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        View GitHub <span aria-hidden="true">→</span>
                    </a>
                </header>

                <div class="github-activity__calendar">
                    <p
                        v-if="status === 'loading'"
                        class="github-activity__message"
                        role="status"
                    >
                        Loading GitHub activity…
                    </p>

                    <p
                        v-else-if="status === 'error'"
                        class="github-activity__message"
                        role="alert"
                    >
                        Unable to load GitHub activity right now.
                    </p>

                    <p
                        v-else-if="status === 'empty'"
                        class="github-activity__message"
                        role="status"
                    >
                        No contribution data found.
                    </p>

                    <div
                        v-else-if="activity"
                        class="github-activity__scroll"
                        tabindex="0"
                        aria-label="Scrollable contribution calendar"
                    >
                        <ol
                            class="github-activity__weeks"
                            aria-label="GitHub contributions by week"
                        >
                            <li
                                v-for="(
                                    week, weekIndex
                                ) in activity.contributions"
                                :key="week[0].date"
                                class="github-activity__week"
                                :aria-label="`Week ${weekIndex + 1}`"
                            >
                                <ol
                                    class="github-activity__days"
                                    :aria-label="`Daily contributions for week ${weekIndex + 1}`"
                                >
                                    <li
                                        v-for="day in week"
                                        :key="day.date"
                                        class="github-activity__day-item"
                                    >
                                        <time
                                            class="github-activity__day"
                                            :class="`intensity-${day.intensity}`"
                                            :datetime="day.date"
                                            :aria-label="
                                                getContributionLabel(day)
                                            "
                                            :title="getContributionLabel(day)"
                                        ></time>
                                    </li>
                                </ol>
                            </li>
                        </ol>
                    </div>
                </div>

                <footer v-if="activity" class="github-activity__footer">
                    <span>
                        <strong>{{ activity.total.toLocaleString() }}</strong>
                        contributions in the last year
                    </span>
                </footer>
            </article>
        </div>
    </section>
</template>
