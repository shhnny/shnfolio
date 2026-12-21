<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { reactive } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { DashboardExpertise } from '@/types/portfolio';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
            {
                title: 'Expertise',
                href: '/dashboard/expertises',
            },
        ],
    },
});

const props = defineProps<{
    expertises: DashboardExpertise[];
}>();

const addForm = useForm({
    name: '',
    percentage: 80,
    is_published: true,
});

const editForms = reactive(
    Object.fromEntries(
        props.expertises.map((expertise) => [
            expertise.id,
            {
                name: expertise.name,
                percentage: expertise.percentage,
                is_published: expertise.is_published,
            },
        ]),
    ),
);

function addExpertise() {
    addForm.post('/dashboard/expertises', {
        preserveScroll: true,
        onSuccess: () => addForm.reset('name', 'percentage'),
    });
}

function saveExpertise(id: number) {
    const form = editForms[id];

    router.put(`/dashboard/expertises/${id}`, form, {
        preserveScroll: true,
    });
}

function deleteExpertise(id: number, name: string) {
    if (!window.confirm(`Are you sure you want to delete "${name}"?`)) {
        return;
    }

    router.delete(`/dashboard/expertises/${id}`, {
        preserveScroll: true,
    });
}

function moveExpertise(index: number, direction: -1 | 1) {
    const reordered = [...props.expertises];
    const targetIndex = index + direction;

    if (targetIndex < 0 || targetIndex >= reordered.length) {
        return;
    }

    [reordered[index], reordered[targetIndex]] = [
        reordered[targetIndex],
        reordered[index],
    ];

    router.put(
        '/dashboard/expertises/reorder',
        {
            order: reordered.map((expertise) => expertise.id),
        },
        {
            preserveScroll: true,
        },
    );
}
</script>

<template>
    <Head title="Manage Expertise" />

    <div class="flex flex-col gap-8">
        <Heading
            title="Manage Expertise"
            description="Add, edit, organize, and control which expertise entries appear on your public portfolio."
        />

        <section class="rounded-xl border border-sidebar-border p-6">
            <h2 class="mb-5 text-base font-semibold">Add expertise</h2>

            <form
                class="grid gap-5 sm:grid-cols-2"
                @submit.prevent="addExpertise"
            >
                <div class="grid gap-2">
                    <Label for="new-name">Expertise name</Label>
                    <Input
                        id="new-name"
                        v-model="addForm.name"
                        placeholder="e.g. Web Development"
                        required
                    />
                    <InputError :message="addForm.errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="new-percentage">Percentage</Label>
                    <Input
                        id="new-percentage"
                        v-model.number="addForm.percentage"
                        type="number"
                        min="0"
                        max="100"
                        required
                    />
                    <InputError :message="addForm.errors.percentage" />
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <input
                        v-model="addForm.is_published"
                        type="checkbox"
                        class="size-4 rounded border-input"
                    />
                    Publish on public portfolio
                </label>

                <div class="flex justify-end sm:col-span-2">
                    <Button type="submit" :disabled="addForm.processing">
                        {{ addForm.processing ? 'Adding...' : 'Add expertise' }}
                    </Button>
                </div>
            </form>
        </section>

        <section class="space-y-5">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold">Existing expertise</h2>
                    <p class="text-sm text-muted-foreground">
                        {{ expertises.length }} entries
                    </p>
                </div>
            </div>

            <div
                v-if="expertises.length === 0"
                class="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground"
            >
                No expertise entries yet. Add your first entry above.
            </div>

            <article
                v-for="(expertise, index) in expertises"
                :key="expertise.id"
                class="space-y-5 rounded-xl border border-sidebar-border p-5"
            >
                <div class="flex items-center justify-between gap-3">
                    <span class="text-xs text-muted-foreground">
                        Entry {{ String(index + 1).padStart(2, '0') }}
                    </span>

                    <span
                        class="rounded-full px-3 py-1 text-xs font-medium"
                        :class="
                            editForms[expertise.id].is_published
                                ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'
                                : 'bg-muted text-muted-foreground'
                        "
                    >
                        {{
                            editForms[expertise.id].is_published
                                ? 'Published'
                                : 'Hidden'
                        }}
                    </span>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label :for="`name-${expertise.id}`">Name</Label>
                        <Input
                            :id="`name-${expertise.id}`"
                            v-model="editForms[expertise.id].name"
                            required
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label :for="`percentage-${expertise.id}`">
                            Percentage
                        </Label>
                        <Input
                            :id="`percentage-${expertise.id}`"
                            v-model.number="editForms[expertise.id].percentage"
                            type="number"
                            min="0"
                            max="100"
                            required
                        />
                    </div>
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <input
                        v-model="editForms[expertise.id].is_published"
                        type="checkbox"
                        class="size-4 rounded border-input"
                    />
                    Show on public portfolio
                </label>

                <div
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-sidebar-border pt-4"
                >
                    <div class="flex gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="index === 0"
                            @click="moveExpertise(index, -1)"
                        >
                            Move up
                        </Button>

                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="index === expertises.length - 1"
                            @click="moveExpertise(index, 1)"
                        >
                            Move down
                        </Button>
                    </div>

                    <div class="flex gap-2">
                        <Button
                            type="button"
                            size="sm"
                            @click="saveExpertise(expertise.id)"
                        >
                            Save changes
                        </Button>

                        <Button
                            type="button"
                            variant="destructive"
                            size="sm"
                            @click="
                                deleteExpertise(expertise.id, expertise.name)
                            "
                        >
                            Delete
                        </Button>
                    </div>
                </div>
            </article>
        </section>
    </div>
</template>
