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

type Member = {
    id: number;
    first_name: string;
    last_name: string;
    email: string | null;
    mobile: string | null;
    date_of_birth?: string | null;
    gender?: number | null;
    relationship?: number | null;
    created_at: string;
};

type PaginationData = {
    data: Member[];
    current_page: number;
    last_page: number;
    total: number;
    per_page: number;
    from: number;
    to: number;
    path: string;
};

type Props = {
    members: PaginationData;
};

const props = defineProps<Props>();
const page = usePage<any>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Members',
        href: '/members',
    },
];

const modalOpen = ref(false);
const isEditing = ref(false);
const errors = ref<Record<string, any>>({});
const processing = ref(false);

const form = ref({
    id: null as number | null,
    first_name: '',
    last_name: '',
    email: '',
    mobile: '',
    date_of_birth: '',
    gender: '',
    relationship: '',
});

const resetForm = () => {
    form.value = {
        id: null,
        first_name: '',
        last_name: '',
        email: '',
        mobile: '',
        date_of_birth: '',
        gender: '',
        relationship: '',
    };
    errors.value = {};
    isEditing.value = false;
};

const openCreateModal = () => {
    resetForm();
    modalOpen.value = true;
};

const openEditModal = (member: Member) => {
    form.value = {
        id: member.id,
        first_name: member.first_name,
        last_name: member.last_name,
        email: member.email ?? '',
        mobile: member.mobile ?? '',
        date_of_birth: member.date_of_birth ?? '',
        gender: member.gender !== undefined && member.gender !== null ? String(member.gender) : '',
        relationship:
            member.relationship !== undefined && member.relationship !== null
                ? String(member.relationship)
                : '',
    };
    isEditing.value = true;
    modalOpen.value = true;
};

const submitForm = () => {
    processing.value = true;
    errors.value = {};

    if (isEditing.value) {
        router.put(`/members/${form.value.id}`, form.value, {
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
        router.post('/members', form.value, {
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
    if (confirm('Are you sure you want to delete this member?')) {
        router.delete(`/members/${userId}`, {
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
    let start = Math.max(1, props.members.current_page - 2);
    let end = Math.min(props.members.last_page, start + maxPages - 1);

    if (end - start < maxPages - 1) {
        start = Math.max(1, end - maxPages + 1);
    }

    for (let i = start; i <= end; i++) {
        pages.push(i);
    }
    return pages;
});

const goToPage = (pageNumber: number) => {
    if (pageNumber >= 1 && pageNumber <= props.members.last_page) {
        router.get('/members', { page: pageNumber });
    }
};
</script>

<template>
    <Head title="Members" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">Members</h1>
                    <p class="text-sm text-muted-foreground">
                        Manage all members in your system
                    </p>
                </div>
                <Button
                    @click="openCreateModal"
                    class="gap-2"
                >
                    <Plus :size="16" />
                    Add Member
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
                        <TableRow v-if="props.members.data.length === 0">
                            <TableCell colspan="4" class="text-center py-8 text-muted-foreground">
                                No members found
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="member in props.members.data" :key="member.id">
                            <TableCell class="font-medium">{{ member.first_name }} {{ member.last_name }}</TableCell>
                            <TableCell>{{ member.email }}</TableCell>
                            <TableCell>
                                {{ new Date(member.created_at).toLocaleDateString() }}
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-2">
                                    <Button
                                        @click="openEditModal(member)"
                                        variant="outline"
                                        size="sm"
                                        class="gap-1"
                                    >
                                        <Edit2 :size="16" />
                                        Edit
                                    </Button>
                                    <Button
                                        @click="deleteUser(member.id)"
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
                    Showing <span class="font-semibold">{{ props.members.from }}</span> to
                    <span class="font-semibold">{{ props.members.to }}</span> of
                    <span class="font-semibold">{{ props.members.total }}</span> members
                </p>
                <div class="flex gap-2">
                    <Button
                        @click="goToPage(props.members.current_page - 1)"
                        :disabled="props.members.current_page === 1"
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
                            :variant="props.members.current_page === page ? 'default' : 'outline'"
                            size="sm"
                            class="min-w-10"
                        >
                            {{ page }}
                        </Button>
                    </div>

                    <Button
                        @click="goToPage(props.members.current_page + 1)"
                        :disabled="props.members.current_page === props.members.last_page"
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
                    {{ isEditing ? 'Edit Member' : 'Create New Member' }}
                </DialogTitle>
                <DialogDescription>
                    {{ isEditing ? 'Update member information' : 'Add a new member to the system' }}
                </DialogDescription>
            </DialogHeader>

            <form @submit.prevent="submitForm" class="space-y-4">
                <!-- First Name Field -->
                <div class="space-y-2">
                    <Label for="first_name">First Name</Label>
                    <Input
                        id="first_name"
                        v-model="form.first_name"
                        type="text"
                        placeholder="Enter first name"
                        required
                    />
                    <InputError :message="(errors.first_name as any)?.[0]" />
                </div>

                <!-- Last Name Field -->
                <div class="space-y-2">
                    <Label for="last_name">Last Name</Label>
                    <Input
                        id="last_name"
                        v-model="form.last_name"
                        type="text"
                        placeholder="Enter last name"
                        required
                    />
                    <InputError :message="(errors.last_name as any)?.[0]" />
                </div>

                <!-- Email Field -->
                <div class="space-y-2">
                    <Label for="email">Email</Label>
                    <Input
                        id="email"
                        v-model="form.email"
                        type="email"
                        placeholder="Enter email address"
                    />
                    <InputError :message="(errors.email as any)?.[0]" />
                </div>

                <!-- Mobile Field -->
                <div class="space-y-2">
                    <Label for="mobile">Mobile</Label>
                    <Input
                        id="mobile"
                        v-model="form.mobile"
                        type="text"
                        placeholder="Enter mobile number"
                    />
                    <InputError :message="(errors.mobile as any)?.[0]" />
                </div>

                <!-- Date of Birth Field -->
                <div class="space-y-2">
                    <Label for="date_of_birth">Date of Birth</Label>
                    <Input
                        id="date_of_birth"
                        v-model="form.date_of_birth"
                        type="date"
                    />
                    <InputError :message="(errors.date_of_birth as any)?.[0]" />
                </div>

                <!-- Gender Field -->
                <div class="space-y-2">
                    <Label>Gender</Label>
                    <div class="flex items-center space-x-4">
                        <div class="flex items-center space-x-2">
                            <input
                                id="gender_male"
                                name="gender"
                                v-model="form.gender"
                                type="radio"
                                value="0"
                                class="h-4 w-4 rounded border-input text-primary focus:ring-primary"
                            />
                            <Label for="gender_male">Male</Label>
                        </div>
                        <div class="flex items-center space-x-2">
                            <input
                                id="gender_female"
                                name="gender"
                                v-model="form.gender"
                                type="radio"
                                value="1"
                                class="h-4 w-4 rounded border-input text-primary focus:ring-primary"
                            />
                            <Label for="gender_female">Female</Label>
                        </div>
                        <div class="flex items-center space-x-2">
                            <input
                                id="gender_other"
                                name="gender"
                                v-model="form.gender"
                                type="radio"
                                value="2"
                                class="h-4 w-4 rounded border-input text-primary focus:ring-primary"
                            />
                            <Label for="gender_other">Other</Label>
                        </div>
                    </div>
                    <InputError :message="(errors.gender as any)?.[0]" />
                </div>

                <!-- Relationship Field -->
                <div class="space-y-2">
                    <Label for="relationship">Relationship</Label>
                    <select
                        id="relationship"
                        v-model="form.relationship"
                        class="w-full rounded-md border border-input bg-transparent px-3 py-2"
                    >
                        <option value="">Select Relationship</option>
                        <option value="0">Parent</option>
                        <option value="1">Child</option>
                        <option value="2">Spouse</option>
                    </select>
                    <InputError :message="(errors.relationship as any)?.[0]" />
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
                        {{ isEditing ? 'Update Member' : 'Create Member' }}
                    </Button>
                </div>
            </form>
        </DialogContent>
    </Dialog>
</template>
