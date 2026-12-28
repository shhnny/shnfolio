<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { index as inboxIndex } from '@/routes/dashboard/inbox';
import { index as projectsIndex } from '@/routes/dashboard/projects';
import { dashboard } from '@/routes';

type DashboardOverview = {
    totalProjects: number;
    publishedProjects: number;
    expertiseEntries: number;
    unreadMessages: number;
};

type RecentInquiry = {
    id: number;
    name: string;
    email: string;
    preview: string;
    createdAt: string | null;
};

const props = defineProps<{
    overview: DashboardOverview;
    recentInquiries: RecentInquiry[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

const statistics = [
    {
        label: 'Total Projects',
        value: props.overview.totalProjects,
    },
    {
        label: 'Published Projects',
        value: props.overview.publishedProjects,
    },
    {
        label: 'Expertise',
        value: props.overview.expertiseEntries,
    },
    {
        label: 'Unread Messages',
        value: props.overview.unreadMessages,
    },
];

function formatDate(value: string | null): string {
    if (!value) {
        return 'Date unavailable';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return 'Date unavailable';
    }

    return new Intl.DateTimeFormat(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(date);
}
</script>

<template>
    <Head title="Dashboard" />

    <div class="space-y-8">
        <Heading title="Dashboard" description="Your portfolio at a glance." />

        <section aria-label="Portfolio statistics">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <Card
                    v-for="statistic in statistics"
                    :key="statistic.label"
                    class="gap-0 border-neutral-200 bg-white py-0 shadow-none dark:border-neutral-800 dark:bg-neutral-950"
                >
                    <CardHeader class="px-5 pt-5 pb-2">
                        <CardTitle
                            class="text-sm font-medium text-neutral-600 dark:text-neutral-400"
                        >
                            {{ statistic.label }}
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="px-5 pb-5">
                        <p class="text-3xl font-semibold tabular-nums">
                            {{ statistic.value }}
                        </p>
                    </CardContent>
                </Card>
            </div>
        </section>

        <Card
            v-if="overview.totalProjects === 0"
            class="gap-0 border-neutral-200 bg-white py-0 shadow-none dark:border-neutral-800 dark:bg-neutral-950"
        >
            <CardContent
                class="flex flex-col items-start justify-between gap-4 px-5 py-5 sm:flex-row sm:items-center"
            >
                <div class="space-y-1">
                    <h2 class="font-medium">No projects yet</h2>
                    <p class="text-sm text-muted-foreground">
                        Add a project to start showcasing your work.
                    </p>
                </div>
                <Button variant="outline" as-child>
                    <Link :href="projectsIndex()">Manage Projects</Link>
                </Button>
            </CardContent>
        </Card>

        <section aria-labelledby="recent-inquiries-title" class="space-y-4">
            <div
                class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="space-y-1">
                    <h2
                        id="recent-inquiries-title"
                        class="text-lg font-semibold tracking-tight"
                    >
                        Recent Inquiries
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        The latest messages sent through your contact form.
                    </p>
                </div>
                <Button variant="outline" as-child>
                    <Link :href="inboxIndex()">View Inbox</Link>
                </Button>
            </div>

            <Card
                class="gap-0 overflow-hidden border-neutral-200 bg-white py-0 shadow-none dark:border-neutral-800 dark:bg-neutral-950"
            >
                <CardContent class="p-0">
                    <ul
                        v-if="recentInquiries.length > 0"
                        class="divide-y divide-neutral-200 dark:divide-neutral-800"
                        aria-label="Recent contact inquiries"
                    >
                        <li
                            v-for="inquiry in recentInquiries"
                            :key="inquiry.id"
                            class="space-y-2 px-5 py-4"
                        >
                            <div
                                class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between sm:gap-4"
                            >
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium">
                                        {{ inquiry.name }}
                                    </p>
                                    <p
                                        class="truncate text-sm text-neutral-600 dark:text-neutral-400"
                                    >
                                        {{ inquiry.email }}
                                    </p>
                                </div>
                                <time
                                    class="shrink-0 text-xs text-neutral-500 dark:text-neutral-400"
                                    :datetime="inquiry.createdAt ?? undefined"
                                >
                                    {{ formatDate(inquiry.createdAt) }}
                                </time>
                            </div>
                            <p
                                class="line-clamp-2 text-sm leading-6 text-neutral-700 dark:text-neutral-300"
                            >
                                {{ inquiry.preview }}
                            </p>
                        </li>
                    </ul>

                    <div
                        v-else
                        class="flex min-h-40 flex-col justify-center gap-1 px-5 py-8"
                        role="status"
                    >
                        <p class="text-sm font-medium">No inquiries yet</p>
                        <p class="text-sm text-muted-foreground">
                            Messages submitted through your contact form will
                            appear here.
                        </p>
                    </div>
                </CardContent>
            </Card>
        </section>
    </div>
</template>
