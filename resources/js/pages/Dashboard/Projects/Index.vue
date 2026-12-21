<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { DashboardProject } from '@/types/portfolio';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Projects', href: '/dashboard/projects' },
        ],
    },
});

const props = defineProps<{
    projects: DashboardProject[];
}>();

const projectUrlPlaceholder = 'https://example.com';

const addForm = useForm({
    title: '',
    description: '',
    category: 'web',
    year: '',
    role: '',
    tools: '',
    project_url: '',
    is_published: true,
    cover_image: null as File | null,
    gallery_images: [] as File[],
    remove_gallery_images: [] as number[],
});

const editForm = useForm({
    title: '',
    description: '',
    category: 'web',
    year: '',
    role: '',
    tools: '',
    project_url: '',
    is_published: true,
    cover_image: null as File | null,
    gallery_images: [] as File[],
    remove_gallery_images: [] as number[],
});

const editDialogOpen = ref(false);
const editingProject = ref<DashboardProject | null>(null);

function setAddCover(event: Event) {
    const input = event.target as HTMLInputElement;
    addForm.cover_image = input.files?.[0] ?? null;
}

function setAddGallery(event: Event) {
    const input = event.target as HTMLInputElement;
    addForm.gallery_images = Array.from(input.files ?? []);
}

function setEditCover(event: Event) {
    const input = event.target as HTMLInputElement;
    editForm.cover_image = input.files?.[0] ?? null;
}

function setEditGallery(event: Event) {
    const input = event.target as HTMLInputElement;
    editForm.gallery_images = Array.from(input.files ?? []);
}

function addProject() {
    addForm
        .transform((data) => ({
            ...data,
            tools: data.tools
                .split(',')
                .map((tool) => tool.trim())
                .filter(Boolean),
        }))
        .post('/dashboard/projects', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                addForm.reset();
            },
        });
}

function openEdit(project: DashboardProject) {
    editingProject.value = project;

    editForm.reset();
    editForm.clearErrors();

    editForm.title = project.title;
    editForm.description = project.description;
    editForm.category = project.category;
    editForm.year = project.year ?? '';
    editForm.role = project.role ?? '';
    editForm.tools = project.tools.join(', ');
    editForm.project_url = project.project_url ?? '';
    editForm.is_published = project.is_published;

    editForm.cover_image = null;
    editForm.gallery_images = [];
    editForm.remove_gallery_images = [];

    editDialogOpen.value = true;
}

function saveProject() {
    if (!editingProject.value) {
        return;
    }

    editForm
        .transform((data) => ({
            ...data,
            tools: data.tools
                .split(',')
                .map((tool) => tool.trim())
                .filter(Boolean),
            _method: 'put',
        }))
        .post(`/dashboard/projects/${editingProject.value.id}`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                editDialogOpen.value = false;
                editingProject.value = null;
                editForm.reset();
            },
        });
}

function toggleGalleryRemoval(imageId: number) {
    const selected = editForm.remove_gallery_images;

    if (selected.includes(imageId)) {
        editForm.remove_gallery_images = selected.filter(
            (id) => id !== imageId,
        );
    } else {
        editForm.remove_gallery_images = [...selected, imageId];
    }
}

function deleteProject(project: DashboardProject) {
    if (
        !window.confirm(
            `Are you sure you want to delete "${project.title}"? This will also delete its uploaded images.`,
        )
    ) {
        return;
    }

    router.delete(`/dashboard/projects/${project.id}`, {
        preserveScroll: true,
    });
}

function moveProject(index: number, direction: -1 | 1) {
    const reordered = [...props.projects];
    const targetIndex = index + direction;

    if (targetIndex < 0 || targetIndex >= reordered.length) {
        return;
    }

    [reordered[index], reordered[targetIndex]] = [
        reordered[targetIndex],
        reordered[index],
    ];

    router.put(
        '/dashboard/projects/reorder',
        {
            order: reordered.map((project) => project.id),
        },
        {
            preserveScroll: true,
        },
    );
}
</script>

<template>
    <Head title="Manage Projects" />

    <div class="flex flex-col gap-8">
        <Heading
            title="Manage Projects"
            description="Add, edit, organize, and control which projects appear on your public portfolio."
        />

        <!-- Add project -->
        <section class="rounded-xl border border-sidebar-border p-6">
            <h2 class="mb-5 text-base font-semibold">Add project</h2>

            <form class="grid gap-5" @submit.prevent="addProject">
                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="new-title">Project title</Label>
                        <Input
                            id="new-title"
                            v-model="addForm.title"
                            placeholder="e.g. Portfolio Website"
                            required
                        />
                        <InputError :message="addForm.errors.title" />
                    </div>

                    <div class="grid gap-2">
                        <Label>Category</Label>
                        <Select v-model="addForm.category">
                            <SelectTrigger class="w-full">
                                <SelectValue placeholder="Select category" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="web">Web</SelectItem>
                                <SelectItem value="motion">Motion</SelectItem>
                                <SelectItem value="photography">
                                    Photography
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="addForm.errors.category" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="new-description">Description</Label>
                    <textarea
                        id="new-description"
                        v-model="addForm.description"
                        rows="4"
                        required
                        class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring/50"
                        placeholder="Describe the project..."
                    />
                    <InputError :message="addForm.errors.description" />
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="new-year">Year</Label>
                        <Input
                            id="new-year"
                            v-model="addForm.year"
                            placeholder="e.g. 2026"
                        />
                        <InputError :message="addForm.errors.year" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="new-role">Role</Label>
                        <Input
                            id="new-role"
                            v-model="addForm.role"
                            placeholder="e.g. UI/UX Designer"
                        />
                        <InputError :message="addForm.errors.role" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="new-tools">Tools</Label>
                    <Input
                        id="new-tools"
                        v-model="addForm.tools"
                        placeholder="e.g. Laravel, Vue, Figma"
                    />
                    <p class="text-xs text-muted-foreground">
                        Separate each tool with a comma.
                    </p>
                    <InputError :message="addForm.errors.tools" />
                </div>

                <div class="grid gap-2">
                    <Label for="new-url">Project URL</Label>
                    <Input
                        id="new-url"
                        v-model="addForm.project_url"
                        type="url"
                        :placeholder="projectUrlPlaceholder"
                    />
                    <InputError :message="addForm.errors.project_url" />
                </div>

                <div class="grid gap-2">
                    <Label for="new-cover">Cover image</Label>
                    <Input
                        id="new-cover"
                        type="file"
                        accept="image/*"
                        @change="setAddCover"
                    />
                    <p class="text-xs text-muted-foreground">
                        Maximum file size: 5 MB.
                    </p>
                    <InputError :message="addForm.errors.cover_image" />
                </div>

                <div class="grid gap-2">
                    <Label for="new-gallery">Gallery images</Label>
                    <Input
                        id="new-gallery"
                        type="file"
                        accept="image/*"
                        multiple
                        @change="setAddGallery"
                    />
                    <p class="text-xs text-muted-foreground">
                        You can select up to 30 images, 5 MB each.
                    </p>
                    <InputError :message="addForm.errors.gallery_images" />
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <input
                        v-model="addForm.is_published"
                        type="checkbox"
                        class="size-4 rounded border-input"
                    />
                    Publish on public portfolio
                </label>

                <div class="flex justify-end">
                    <Button type="submit" :disabled="addForm.processing">
                        {{
                            addForm.processing
                                ? 'Adding project...'
                                : 'Add project'
                        }}
                    </Button>
                </div>
            </form>
        </section>

        <!-- Existing projects -->
        <section class="space-y-5">
            <div>
                <h2 class="text-base font-semibold">Existing projects</h2>
                <p class="text-sm text-muted-foreground">
                    {{ projects.length }}
                    {{ projects.length === 1 ? 'project' : 'projects' }}
                </p>
            </div>

            <div
                v-if="projects.length === 0"
                class="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground"
            >
                No projects yet. Add your first project above.
            </div>

            <article
                v-for="(project, index) in projects"
                :key="project.id"
                class="space-y-5 rounded-xl border border-sidebar-border p-5"
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <span class="text-xs text-muted-foreground">
                        Project {{ String(index + 1).padStart(2, '0') }}
                    </span>

                    <span
                        class="rounded-full px-3 py-1 text-xs font-medium"
                        :class="
                            project.is_published
                                ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'
                                : 'bg-muted text-muted-foreground'
                        "
                    >
                        {{ project.is_published ? 'Published' : 'Hidden' }}
                    </span>
                </div>

                <div class="flex flex-col gap-5 sm:flex-row">
                    <div
                        class="aspect-video w-full overflow-hidden rounded-lg bg-muted sm:w-48 sm:shrink-0"
                    >
                        <img
                            v-if="project.cover_image"
                            :src="project.cover_image"
                            :alt="`${project.title} cover`"
                            class="size-full object-cover"
                        />
                        <div
                            v-else
                            class="flex size-full items-center justify-center text-sm text-muted-foreground"
                        >
                            No cover image
                        </div>
                    </div>

                    <div class="min-w-0 flex-1 space-y-2">
                        <h3 class="font-semibold">{{ project.title }}</h3>

                        <div class="flex flex-wrap gap-2">
                            <span
                                class="rounded-full bg-muted px-2.5 py-1 text-xs capitalize"
                            >
                                {{ project.category }}
                            </span>
                            <span
                                v-if="project.year"
                                class="text-xs text-muted-foreground"
                            >
                                {{ project.year }}
                            </span>
                        </div>

                        <p
                            class="text-sm text-muted-foreground"
                            style="
                                display: -webkit-box;
                                -webkit-box-orient: vertical;
                                -webkit-line-clamp: 3;
                                overflow: hidden;
                            "
                        >
                            {{ project.description }}
                        </p>

                        <p class="text-xs text-muted-foreground">
                            {{ project.images.length }} gallery images
                        </p>
                    </div>
                </div>

                <div
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-sidebar-border pt-4"
                >
                    <div class="flex gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="index === 0"
                            @click="moveProject(index, -1)"
                        >
                            Move up
                        </Button>

                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="index === projects.length - 1"
                            @click="moveProject(index, 1)"
                        >
                            Move down
                        </Button>
                    </div>

                    <div class="flex gap-2">
                        <Button
                            type="button"
                            size="sm"
                            @click="openEdit(project)"
                        >
                            Edit
                        </Button>

                        <Button
                            type="button"
                            variant="destructive"
                            size="sm"
                            @click="deleteProject(project)"
                        >
                            Delete
                        </Button>
                    </div>
                </div>
            </article>
        </section>

        <!-- Edit project dialog -->
        <Dialog v-model:open="editDialogOpen">
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Edit project</DialogTitle>
                    <DialogDescription>
                        Update the project details, cover image, and gallery.
                    </DialogDescription>
                </DialogHeader>

                <form class="grid gap-5" @submit.prevent="saveProject">
                    <div class="grid gap-2">
                        <Label for="edit-title">Project title</Label>
                        <Input
                            id="edit-title"
                            v-model="editForm.title"
                            required
                        />
                        <InputError :message="editForm.errors.title" />
                    </div>

                    <div class="grid gap-2">
                        <Label>Category</Label>
                        <Select v-model="editForm.category">
                            <SelectTrigger class="w-full">
                                <SelectValue placeholder="Select category" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="web">Web</SelectItem>
                                <SelectItem value="motion">Motion</SelectItem>
                                <SelectItem value="photography">
                                    Photography
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="editForm.errors.category" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="edit-description">Description</Label>
                        <textarea
                            id="edit-description"
                            v-model="editForm.description"
                            rows="4"
                            required
                            class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring/50"
                        />
                        <InputError :message="editForm.errors.description" />
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="edit-year">Year</Label>
                            <Input id="edit-year" v-model="editForm.year" />
                            <InputError :message="editForm.errors.year" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="edit-role">Role</Label>
                            <Input id="edit-role" v-model="editForm.role" />
                            <InputError :message="editForm.errors.role" />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="edit-tools">Tools</Label>
                        <Input id="edit-tools" v-model="editForm.tools" />
                        <p class="text-xs text-muted-foreground">
                            Separate each tool with a comma.
                        </p>
                        <InputError :message="editForm.errors.tools" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="edit-url">Project URL</Label>
                        <Input
                            id="edit-url"
                            v-model="editForm.project_url"
                            type="url"
                        />
                        <InputError :message="editForm.errors.project_url" />
                    </div>

                    <div class="grid gap-3">
                        <Label>Current cover image</Label>

                        <div
                            v-if="editingProject?.cover_image"
                            class="aspect-video max-w-sm overflow-hidden rounded-lg bg-muted"
                        >
                            <img
                                :src="editingProject.cover_image"
                                :alt="`${editingProject.title} cover`"
                                class="size-full object-cover"
                            />
                        </div>

                        <p v-else class="text-sm text-muted-foreground">
                            No cover image uploaded.
                        </p>

                        <Label for="edit-cover">Replace cover image</Label>
                        <Input
                            id="edit-cover"
                            type="file"
                            accept="image/*"
                            @change="setEditCover"
                        />
                        <InputError :message="editForm.errors.cover_image" />
                    </div>

                    <div class="grid gap-3">
                        <Label>Current gallery</Label>

                        <div
                            v-if="editingProject?.images.length"
                            class="grid grid-cols-2 gap-3 sm:grid-cols-3"
                        >
                            <div
                                v-for="image in editingProject.images"
                                :key="image.id"
                                class="space-y-2"
                            >
                                <div
                                    class="aspect-square overflow-hidden rounded-lg bg-muted"
                                    :class="
                                        editForm.remove_gallery_images.includes(
                                            image.id,
                                        )
                                            ? 'opacity-40'
                                            : ''
                                    "
                                >
                                    <img
                                        :src="image.url"
                                        :alt="`Gallery image ${image.id}`"
                                        class="size-full object-cover"
                                    />
                                </div>

                                <label class="flex items-center gap-2 text-xs">
                                    <input
                                        type="checkbox"
                                        class="size-4 rounded border-input"
                                        :checked="
                                            editForm.remove_gallery_images.includes(
                                                image.id,
                                            )
                                        "
                                        @change="toggleGalleryRemoval(image.id)"
                                    />
                                    Remove image
                                </label>
                            </div>
                        </div>

                        <p v-else class="text-sm text-muted-foreground">
                            No gallery images uploaded.
                        </p>

                        <Label for="edit-gallery">Add gallery images</Label>
                        <Input
                            id="edit-gallery"
                            type="file"
                            accept="image/*"
                            multiple
                            @change="setEditGallery"
                        />
                        <InputError :message="editForm.errors.gallery_images" />
                        <p class="text-xs text-muted-foreground">
                            Select up to 30 new images, 5 MB each.
                        </p>
                    </div>

                    <label class="flex items-center gap-2 text-sm">
                        <input
                            v-model="editForm.is_published"
                            type="checkbox"
                            class="size-4 rounded border-input"
                        />
                        Show on public portfolio
                    </label>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            :disabled="editForm.processing"
                            @click="editDialogOpen = false"
                        >
                            Cancel
                        </Button>

                        <Button type="submit" :disabled="editForm.processing">
                            {{
                                editForm.processing
                                    ? 'Saving...'
                                    : 'Save changes'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
