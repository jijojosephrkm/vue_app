<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { Plus, Edit2, Trash2 } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/InputError.vue';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { BreadcrumbItem } from '@/types';

type User = {
    id: number;
    name: string;
    email: string;
    created_at: string;
};

type PaginationData = {
    data: User[];
    current_page: number;
    last_page: number;
    total: number;
    per_page: number;
    from: number;
    to: number;
    path: string;
};

type Props = {
    users: PaginationData;
};

const props = defineProps<Props>();
const page = usePage<any>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Users',
        href: '/app/users',
    },
];

const modalOpen = ref(false);
const isEditing = ref(false);
const errors = ref<Record<string, any>>({});
const processing = ref(false);

const form = ref({
    id: null as number | null,
    name: '',
    email: '',
    password: '',
});

const resetForm = () => {
    form.value = {
        id: null,
        name: '',
        email: '',
        password: '',
    };
    errors.value = {};
    isEditing.value = false;
};

const openCreateModal = () => {
    resetForm();
    modalOpen.value = true;
};

const openEditModal = (user: User) => {
    form.value = {
        id: user.id,
        name: user.name,
        email: user.email,
        password: '',
    };
    isEditing.value = true;
    modalOpen.value = true;
};

const submitForm = () => {
    processing.value = true;
    errors.value = {};

    if (isEditing.value) {
        router.put(`/users/${form.value.id}`, form.value, {
            onError: (err: any) => {
                errors.value = err;
            },
            onSuccess: () => {
                modalOpen.value = false;
                resetForm();
            },
            onFinish: () => {
                processing.value = false;
            },
        });
    } else {
        router.post('/users', form.value, {
            onError: (err: any) => {
                errors.value = err;
            },
            onSuccess: () => {
                modalOpen.value = false;
                resetForm();
            },
            onFinish: () => {
                processing.value = false;
            },
        });
    }
};

const deleteUser = (userId: number) => {
    if (confirm('Are you sure you want to delete this user?')) {
        router.delete(`/users/${userId}`, {
            onFinish: () => {
                processing.value = false;
            },
        });
    }
};

// Pagination methods
const pageNumbers = computed(() => {
    const pages: number[] = [];
    const maxPages = 5; // Show max 5 page buttons
    let start = Math.max(1, props.users.current_page - 2);
    let end = Math.min(props.users.last_page, start + maxPages - 1);

    if (end - start < maxPages - 1) {
        start = Math.max(1, end - maxPages + 1);
    }

    for (let i = start; i <= end; i++) {
        pages.push(i);
    }
    return pages;
});

const goToPage = (pageNumber: number) => {
    if (pageNumber >= 1 && pageNumber <= props.users.last_page) {
        router.get('/users', { page: pageNumber });
    }
};
</script>

<template>
    <Head title="Users" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">Users</h1>
                    <p class="text-sm text-muted-foreground">
                        Manage all users in your system
                    </p>
                </div>
                <Button
                    @click="openCreateModal"
                    class="gap-2"
                >
                    <Plus :size="16" />
                    Add User
                </Button>
            </div>

            <!-- Success Message -->
            <div
                v-if="page.props.flash as any && (page.props.flash as any).success"
                class="rounded-lg border border-green-200 bg-green-50 p-4 text-green-800 dark:border-green-900 dark:bg-green-900/20 dark:text-green-200"
            >
                {{ (page.props.flash as any).success }}
            </div>

            <!-- Users Table -->
            <div class="rounded-lg border dark:border-sidebar-border overflow-hidden">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Name</TableHead>
                            <TableHead>Email</TableHead>
                            <TableHead>Created</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="props.users.data.length === 0">
                            <TableCell colspan="4" class="text-center py-8 text-muted-foreground">
                                No users found
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="user in props.users.data" :key="user.id">
                            <TableCell class="font-medium">{{ user.name }}</TableCell>
                            <TableCell>{{ user.email }}</TableCell>
                            <TableCell>
                                {{ new Date(user.created_at).toLocaleDateString() }}
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-2">
                                    <Button
                                        @click="openEditModal(user)"
                                        variant="outline"
                                        size="sm"
                                        class="gap-1"
                                    >
                                        <Edit2 :size="16" />
                                        Edit
                                    </Button>
                                    <Button
                                        @click="deleteUser(user.id)"
                                        variant="destructive"
                                        size="sm"
                                        class="gap-1"
                                    >
                                        <Trash2 :size="16" />
                                        Delete
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <!-- Pagination Info and Controls -->
            <div class="flex items-center justify-between">
                <p class="text-sm text-muted-foreground">
                    Showing <span class="font-semibold">{{ props.users.from }}</span> to
                    <span class="font-semibold">{{ props.users.to }}</span> of
                    <span class="font-semibold">{{ props.users.total }}</span> users
                </p>
                <div class="flex gap-2">
                    <Button
                        @click="goToPage(props.users.current_page - 1)"
                        :disabled="props.users.current_page === 1"
                        variant="outline"
                        size="sm"
                    >
                        Previous
                    </Button>

                    <!-- Page Numbers -->
                    <div class="flex gap-1">
                        <Button
                            v-for="page in pageNumbers"
                            :key="page"
                            @click="goToPage(page)"
                            :variant="props.users.current_page === page ? 'default' : 'outline'"
                            size="sm"
                            class="min-w-10"
                        >
                            {{ page }}
                        </Button>
                    </div>

                    <Button
                        @click="goToPage(props.users.current_page + 1)"
                        :disabled="props.users.current_page === props.users.last_page"
                        variant="outline"
                        size="sm"
                    >
                        Next
                    </Button>
                </div>
            </div>
        </div>
    </AppLayout>

    <!-- CRUD Modal -->
    <Dialog v-model:open="modalOpen">
        <DialogContent class="sm:max-w-[425px]">
            <DialogHeader>
                <DialogTitle>
                    {{ isEditing ? 'Edit User' : 'Create New User' }}
                </DialogTitle>
                <DialogDescription>
                    {{ isEditing ? 'Update user information' : 'Add a new user to the system' }}
                </DialogDescription>
            </DialogHeader>

            <form @submit.prevent="submitForm" class="space-y-4">
                <!-- Name Field -->
                <div class="space-y-2">
                    <Label for="name">Name</Label>
                    <Input
                        id="name"
                        v-model="form.name"
                        type="text"
                        placeholder="Enter user name"
                        required
                    />
                    <InputError :message="(errors.name as any)?.[0]" />
                </div>

                <!-- Email Field -->
                <div class="space-y-2">
                    <Label for="email">Email</Label>
                    <Input
                        id="email"
                        v-model="form.email"
                        type="email"
                        placeholder="Enter email address"
                        required
                    />
                    <InputError :message="(errors.email as any)?.[0]" />
                </div>

                <!-- Password Field -->
                <div class="space-y-2">
                    <Label for="password">
                        Password
                        <span v-if="isEditing" class="text-xs text-muted-foreground">
                            (leave empty to keep current password)
                        </span>
                    </Label>
                    <Input
                        id="password"
                        v-model="form.password"
                        type="password"
                        placeholder="Enter password"
                        :required="!isEditing"
                        :minlength="isEditing ? undefined : 8"
                    />
                    <InputError :message="(errors.password as any)?.[0]" />
                </div>

                <!-- Form Actions -->
                <div class="flex justify-end gap-2 pt-4">
                    <Button
                        @click="modalOpen = false"
                        variant="outline"
                        type="button"
                    >
                        Cancel
                    </Button>
                    <Button
                        :disabled="processing"
                        type="submit"
                    >
                        {{ isEditing ? 'Update User' : 'Create User' }}
                    </Button>
                </div>
            </form>
        </DialogContent>
    </Dialog>
</template>
