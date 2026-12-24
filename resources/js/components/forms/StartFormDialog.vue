<script setup lang="ts">
// Pick the patient and the form; the tablet page opens, ready to hand over.
import { Link } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { formatDate } from '@/lib/format';
import { FORM_LABELS } from '@/lib/labels';
import { create } from '@/routes/forms';
import { index as patientsIndex } from '@/routes/patients';

const props = defineProps<{
    patients: { id: number; name: string; birth_date: string | null }[];
}>();

const open = defineModel<boolean>('open', { default: false });
const search = ref('');

watch(open, () => (search.value = ''));

const found = computed(() => {
    const words = search.value.toLowerCase().split(/\s+/).filter(Boolean);

    return props.patients
        .filter(({ name }) =>
            words.every((word) => name.toLowerCase().includes(word)),
        )
        .slice(0, 50);
});
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-xl">
            <DialogHeader>
                <DialogTitle>Fill in a form</DialogTitle>
                <DialogDescription>
                    Choose the patient's form, then hand over the tablet.
                </DialogDescription>
            </DialogHeader>

            <div class="relative">
                <Search
                    class="absolute top-3 left-3 size-4 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    class="h-10 pl-9"
                    placeholder="Search by name"
                    aria-label="Search by name"
                />
            </div>

            <div
                class="max-h-[50vh] divide-y overflow-y-auto rounded-lg border"
            >
                <p
                    v-if="!found.length"
                    class="px-4 py-8 text-center text-sm text-muted-foreground"
                >
                    No patient found.
                </p>
                <div
                    v-for="patient in found"
                    :key="patient.id"
                    class="flex flex-wrap items-center gap-2 px-3 py-2.5"
                >
                    <div class="min-w-32 flex-1 text-sm">
                        <div class="font-medium">{{ patient.name }}</div>
                        <div
                            v-if="patient.birth_date"
                            class="text-xs text-muted-foreground"
                        >
                            Born {{ formatDate(patient.birth_date) }}
                        </div>
                    </div>
                    <Button
                        v-for="(label, type) in FORM_LABELS"
                        :key="type"
                        variant="outline"
                        class="h-10"
                        as-child
                    >
                        <Link :href="create({ patient: patient.id, type })">
                            {{ label }}
                        </Link>
                    </Button>
                </div>
            </div>

            <p class="text-sm text-muted-foreground">
                Not in the list?
                <Link
                    :href="patientsIndex({ query: { new: 1 } })"
                    class="font-medium text-foreground underline underline-offset-4"
                    >Add the patient first</Link
                >.
            </p>
        </DialogContent>
    </Dialog>
</template>
