<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Inbox, Mail, Search } from '@lucide/vue';
import { reactive, watch } from 'vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { dashboard } from '@/routes';
import {
    index as inboxIndex,
    read as markMessageRead,
} from '@/routes/dashboard/inbox';

type ContactSummary = {
    id: number;
    name: string;
    email: string;
    preview: string;
    is_read: boolean;
    created_at: string | null;
};

type SelectedContact = ContactSummary & {
    message: string;
};

type InboxStatus = 'all' | 'unread' | 'read';

const props = defineProps<{
    contacts: ContactSummary[];
    pagination: {
        current_page: number;
        last_page: number;
        total: number;
    };
    filters: {
        search: string;
        status: InboxStatus;
    };
    selectedContact: SelectedContact | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Inbox', href: inboxIndex() },
        ],
    },
});

const filters = reactive({
    search: props.filters.search,
    status: props.filters.status,
});

watch(
    () => props.filters,
    (currentFilters) => {
        filters.search = currentFilters.search;
        filters.status = currentFilters.status;
    },
);

const statusFilters: { label: string; value: InboxStatus }[] = [
    { label: 'All Messages', value: 'all' },
    { label: 'Unread', value: 'unread' },
    { label: 'Read', value: 'read' },
];

function visitInbox(
    status: InboxStatus = filters.status,
    page = 1,
    message?: number,
) {
    router.get(
        inboxIndex.url(),
        {
            search: filters.search.trim() || undefined,
            status,
            page: page > 1 ? page : undefined,
            message,
        },
        {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        },
    );
}

function openMessage(contact: ContactSummary) {
    visitInbox(filters.status, props.pagination.current_page, contact.id);
}

function markSelectedMessageAsRead() {
    if (!props.selectedContact || props.selectedContact.is_read) {
        return;
    }

    router.patch(
        markMessageRead.url(props.selectedContact.id),
        {},
        {
            preserveScroll: true,
        },
    );
}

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
    <Head title="Inbox" />

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <Button variant="outline" as-child>
                    <Link :href="dashboard()">
                        <span aria-hidden="true">←</span>
                        Back to Dashboard
                    </Link>
                </Button>
            </div>
            <p class="text-sm text-muted-foreground">
                {{ pagination.total }}
                {{ pagination.total === 1 ? 'message' : 'messages' }}
            </p>
        </div>

        <header class="space-y-1">
            <Heading title="Inbox" />
            <p class="text-sm text-muted-foreground">
                Manage and organize your messages.
            </p>
        </header>

        <section
            aria-label="Inbox messages"
            class="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-800 dark:bg-neutral-950"
        >
            <div
                class="flex flex-col gap-4 border-b border-neutral-200 p-4 sm:p-5 dark:border-neutral-800"
            >
                <form
                    class="flex flex-col gap-3 sm:flex-row"
                    role="search"
                    @submit.prevent="visitInbox(filters.status)"
                >
                    <label class="relative min-w-0 flex-1">
                        <span class="sr-only">Search messages</span>
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-neutral-500"
                            aria-hidden="true"
                        />
                        <Input
                            v-model="filters.search"
                            type="search"
                            placeholder="Search messages"
                            class="pl-9"
                        />
                    </label>
                    <Button
                        type="submit"
                        class="bg-black text-white hover:bg-neutral-800 dark:bg-white dark:text-black dark:hover:bg-neutral-200"
                    >
                        Search
                    </Button>
                </form>

                <div
                    class="flex flex-wrap gap-2"
                    role="group"
                    aria-label="Filter messages"
                >
                    <Button
                        v-for="statusFilter in statusFilters"
                        :key="statusFilter.value"
                        type="button"
                        :variant="
                            filters.status === statusFilter.value
                                ? 'secondary'
                                : 'ghost'
                        "
                        :aria-pressed="filters.status === statusFilter.value"
                        @click="visitInbox(statusFilter.value)"
                    >
                        {{ statusFilter.label }}
                    </Button>
                </div>
            </div>

            <div
                class="grid min-h-[420px] grid-cols-1 xl:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)]"
            >
                <div
                    class="min-w-0 border-b border-neutral-200 xl:border-r xl:border-b-0 dark:border-neutral-800"
                >
                    <ul
                        v-if="contacts.length"
                        class="divide-y divide-neutral-200 dark:divide-neutral-800"
                        aria-label="Messages"
                    >
                        <li v-for="contact in contacts" :key="contact.id">
                            <button
                                type="button"
                                class="block w-full border-l-2 px-4 py-4 text-left transition-colors hover:bg-neutral-50 focus-visible:outline-2 focus-visible:outline-offset-[-3px] focus-visible:outline-black sm:px-5 dark:hover:bg-neutral-900 dark:focus-visible:outline-white"
                                :class="
                                    selectedContact?.id === contact.id
                                        ? 'border-l-black bg-neutral-50 dark:border-l-white dark:bg-neutral-900'
                                        : contact.is_read
                                          ? 'border-l-transparent'
                                          : 'border-l-black bg-neutral-50/70 dark:border-l-white dark:bg-neutral-900/50'
                                "
                                :aria-current="
                                    selectedContact?.id === contact.id
                                        ? 'true'
                                        : undefined
                                "
                                @click="openMessage(contact)"
                            >
                                <span
                                    class="flex items-start justify-between gap-3"
                                >
                                    <span class="min-w-0">
                                        <span
                                            class="block truncate text-sm"
                                            :class="
                                                contact.is_read
                                                    ? 'font-medium'
                                                    : 'font-bold'
                                            "
                                        >
                                            {{ contact.name }}
                                        </span>
                                        <span
                                            class="mt-0.5 block truncate text-xs text-neutral-600 dark:text-neutral-400"
                                        >
                                            {{ contact.email }}
                                        </span>
                                    </span>
                                    <span
                                        class="shrink-0 text-right text-xs text-neutral-500"
                                    >
                                        {{ formatDate(contact.created_at) }}
                                    </span>
                                </span>

                                <span
                                    class="mt-3 block overflow-hidden text-sm leading-5 text-ellipsis text-neutral-700 dark:text-neutral-300"
                                    style="
                                        display: -webkit-box;
                                        -webkit-box-orient: vertical;
                                        -webkit-line-clamp: 2;
                                    "
                                >
                                    {{ contact.preview }}
                                </span>

                                <span
                                    class="mt-3 inline-flex items-center gap-1.5 text-[11px] font-medium tracking-wide text-neutral-600 uppercase dark:text-neutral-400"
                                >
                                    <span
                                        v-if="!contact.is_read"
                                        class="size-1.5 rounded-full bg-black dark:bg-white"
                                        aria-hidden="true"
                                    ></span>
                                    {{ contact.is_read ? 'Read' : 'Unread' }}
                                </span>
                            </button>
                        </li>
                    </ul>

                    <div
                        v-else
                        class="flex min-h-[260px] flex-col items-center justify-center gap-3 px-6 text-center"
                        role="status"
                    >
                        <Inbox
                            class="size-8 text-neutral-400"
                            aria-hidden="true"
                        />
                        <div class="space-y-1">
                            <p class="font-medium">No messages found</p>
                            <p class="text-sm text-muted-foreground">
                                {{
                                    filters.search || filters.status !== 'all'
                                        ? 'Try changing your search or filter.'
                                        : 'Messages sent through the contact form will appear here.'
                                }}
                            </p>
                        </div>
                    </div>

                    <nav
                        v-if="pagination.last_page > 1"
                        class="flex items-center justify-between border-t border-neutral-200 px-4 py-3 sm:px-5 dark:border-neutral-800"
                        aria-label="Inbox pagination"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="pagination.current_page <= 1"
                            @click="
                                visitInbox(
                                    filters.status,
                                    pagination.current_page - 1,
                                    selectedContact?.id,
                                )
                            "
                        >
                            Previous
                        </Button>
                        <span class="text-xs text-muted-foreground">
                            Page {{ pagination.current_page }} of
                            {{ pagination.last_page }}
                        </span>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="
                                pagination.current_page >= pagination.last_page
                            "
                            @click="
                                visitInbox(
                                    filters.status,
                                    pagination.current_page + 1,
                                    selectedContact?.id,
                                )
                            "
                        >
                            Next
                        </Button>
                    </nav>
                </div>

                <article
                    v-if="selectedContact"
                    class="min-w-0 p-5 sm:p-7"
                    aria-labelledby="message-detail-title"
                >
                    <div
                        class="flex flex-wrap items-start justify-between gap-4 border-b border-neutral-200 pb-5 dark:border-neutral-800"
                    >
                        <div class="min-w-0">
                            <h2
                                id="message-detail-title"
                                class="text-lg font-semibold break-words"
                            >
                                {{ selectedContact.name }}
                            </h2>
                            <a
                                class="mt-1 block text-sm break-all text-neutral-600 underline decoration-neutral-300 underline-offset-4 hover:text-black focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-black dark:text-neutral-400 dark:hover:text-white dark:focus-visible:outline-white"
                                :href="`mailto:${selectedContact.email}`"
                            >
                                {{ selectedContact.email }}
                            </a>
                        </div>
                        <Button
                            v-if="!selectedContact.is_read"
                            type="button"
                            variant="outline"
                            @click="markSelectedMessageAsRead"
                        >
                            Mark as read
                        </Button>
                    </div>

                    <p
                        class="mt-5 text-xs text-neutral-500 dark:text-neutral-400"
                    >
                        {{ formatDate(selectedContact.created_at) }}
                    </p>
                    <p
                        class="mt-6 text-sm leading-7 break-words whitespace-pre-wrap"
                    >
                        {{ selectedContact.message }}
                    </p>
                </article>

                <div
                    v-else
                    class="hidden flex-col items-center justify-center gap-3 p-8 text-center text-neutral-500 xl:flex dark:text-neutral-400"
                >
                    <Mail class="size-8" aria-hidden="true" />
                    <p class="text-sm">
                        Select a message to read its full contents.
                    </p>
                </div>
            </div>
        </section>
    </div>
</template>
