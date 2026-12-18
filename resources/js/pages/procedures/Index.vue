<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2, Video } from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { CATEGORY_LABELS, UNIT_LABELS, VISUAL_LABELS } from '@/lib/labels';
import { destroy, index, store, update } from '@/routes/procedures';
import type { Unit, Visual } from '@/types/plan';

// Kept out of the template: a literal URL there confuses vue-tsc's template type checking.
const VIDEO_PLACEHOLDER = 'https://www.youtube.com/watch?v=…';

interface Procedure {
    id: number;
    category: string;
    code: string | null;
    name: Record<string, string>;
    price: string;
    unit: Unit;
    visual: Visual;
    video_url: string | null;
    is_active: boolean;
}

const props = defineProps<{
    procedures: Procedure[];
    currency: string;
    categories: string[];
    units: Unit[];
    visuals: Visual[];
    languages: Record<string, string>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Price list', href: index() }],
    },
});

const groups = computed(() =>
    props.categories
        .map((category) => ({
            category,
            items: props.procedures.filter((p) => p.category === category),
        }))
        .filter((group) => group.items.length),
);

function patch(procedure: Procedure, data: Record<string, string | number | boolean>): void {
    router.patch(update(procedure.id).url, data, { preserveScroll: true, preserveState: true });
}

function savePrice(procedure: Procedure, event: Event): void {
    const value = Number((event.target as HTMLInputElement).value);

    if (!Number.isNaN(value) && value >= 0 && value !== Number(procedure.price)) {
        patch(procedure, { price: value });
    }
}

function remove(procedure: Procedure): void {
    if (confirm(`Delete "${procedure.name.en}" from the price list? Existing plans keep their copy.`)) {
        router.delete(destroy(procedure.id).url, { preserveScroll: true });
    }
}

// --- Add / edit dialog -------------------------------------------------------

const dialogOpen = ref(false);
const editing = ref<Procedure | null>(null);

const emptyNames = () => Object.fromEntries(Object.keys(props.languages).map((code) => [code, '']));

const form = useForm({
    category: 'prosthetics',
    name: emptyNames() as Record<string, string>,
    price: 0 as number | string,
    unit: 'tooth' as Unit,
    visual: 'crown' as Visual,
    video_url: '',
    is_active: true,
});

function openDialog(procedure: Procedure | null): void {
    editing.value = procedure;
    form.clearErrors();
    form.category = procedure?.category ?? 'prosthetics';
    form.name = { ...emptyNames(), ...(procedure?.name ?? {}) };
    form.price = procedure ? Number(procedure.price) : 0;
    form.unit = procedure?.unit ?? 'tooth';
    form.visual = procedure?.visual ?? 'crown';
    form.video_url = procedure?.video_url ?? '';
    form.is_active = procedure?.is_active ?? true;
    dialogOpen.value = true;
}

function submit(): void {
    const options = { preserveScroll: true, onSuccess: () => (dialogOpen.value = false) };

    if (editing.value) {
        form.patch(update(editing.value.id).url, options);
    } else {
        form.post(store().url, options);
    }
}
</script>

<template>
    <Head title="Price list" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold tracking-tight">Price list</h1>
                <p class="max-w-2xl text-sm text-muted-foreground">
                    Prices in {{ currency }}. They are example prices for Albania: change them to your own.
                    "Shows on chart as" decides how the treatment is drawn on the tooth chart and in the animation.
                </p>
            </div>
            <Button @click="openDialog(null)"><Plus class="size-4" />Add treatment</Button>
        </div>

        <div
            v-for="group in groups"
            :key="group.category"
            class="overflow-hidden rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
        >
            <div class="border-b bg-muted/40 px-4 py-2 text-sm font-medium">
                {{ CATEGORY_LABELS[group.category] ?? group.category }}
            </div>
            <div class="divide-y">
                <div
                    v-for="procedure in group.items"
                    :key="procedure.id"
                    class="flex flex-wrap items-center gap-3 px-4 py-2.5 text-sm"
                    :class="{ 'opacity-50': !procedure.is_active }"
                >
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5 font-medium">
                            {{ procedure.name.en }}
                            <Video v-if="procedure.video_url" class="size-3.5 text-muted-foreground" />
                        </div>
                        <div class="text-xs text-muted-foreground">
                            {{ UNIT_LABELS[procedure.unit] }} · shows on chart as {{ VISUAL_LABELS[procedure.visual] }}
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-xs text-muted-foreground">
                        <input
                            type="checkbox"
                            class="size-4 accent-primary"
                            :checked="procedure.is_active"
                            @change="patch(procedure, { is_active: ($event.target as HTMLInputElement).checked })"
                        />
                        Active
                    </label>
                    <div class="relative w-32">
                        <Input
                            type="number"
                            min="0"
                            step="1"
                            class="pr-12 text-right tabular-nums"
                            :default-value="Number(procedure.price)"
                            @change="savePrice(procedure, $event)"
                        />
                        <span class="pointer-events-none absolute top-2 right-3 text-xs text-muted-foreground">{{ currency }}</span>
                    </div>
                    <Button size="sm" variant="ghost" title="Edit" @click="openDialog(procedure)"><Pencil class="size-4" /></Button>
                    <Button size="sm" variant="ghost" class="text-destructive" title="Delete" @click="remove(procedure)"><Trash2 class="size-4" /></Button>
                </div>
            </div>
        </div>

        <Dialog v-model:open="dialogOpen">
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-xl">
                <form class="space-y-5" @submit.prevent="submit">
                    <DialogHeader>
                        <DialogTitle>{{ editing ? 'Edit treatment' : 'Add treatment' }}</DialogTitle>
                        <DialogDescription>
                            The name is shown to patients in their language. English is required; empty
                            languages fall back to English.
                        </DialogDescription>
                    </DialogHeader>

                    <div class="grid gap-3">
                        <div v-for="(label, code) in languages" :key="code" class="grid grid-cols-[6.5rem_1fr] items-center gap-3">
                            <Label :for="`name-${code}`" class="text-muted-foreground">{{ label }}</Label>
                            <Input :id="`name-${code}`" v-model="form.name[code]" :required="code === 'en'" />
                        </div>
                        <InputError :message="form.errors['name.en'] || form.errors.name" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="grid gap-1.5">
                            <Label>Category</Label>
                            <NativeSelect v-model="form.category">
                                <option v-for="category in categories" :key="category" :value="category">
                                    {{ CATEGORY_LABELS[category] ?? category }}
                                </option>
                            </NativeSelect>
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Price ({{ currency }})</Label>
                            <Input v-model="form.price" type="number" min="0" step="0.01" required />
                            <InputError :message="form.errors.price" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Charged</Label>
                            <NativeSelect v-model="form.unit">
                                <option v-for="unit in units" :key="unit" :value="unit">{{ UNIT_LABELS[unit] }}</option>
                            </NativeSelect>
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Shows on chart as</Label>
                            <NativeSelect v-model="form.visual">
                                <option v-for="visual in visuals" :key="visual" :value="visual">{{ VISUAL_LABELS[visual] }}</option>
                            </NativeSelect>
                        </div>
                    </div>

                    <div class="grid gap-1.5">
                        <Label>Video link (optional)</Label>
                        <Input v-model="form.video_url" type="url" :placeholder="VIDEO_PLACEHOLDER" />
                        <p class="text-xs text-muted-foreground">
                            Your own video explaining this treatment. Patients see a "Watch video" link next to it.
                        </p>
                        <InputError :message="form.errors.video_url" />
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="secondary" @click="dialogOpen = false">Cancel</Button>
                        <Button type="submit" :disabled="form.processing">Save</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
