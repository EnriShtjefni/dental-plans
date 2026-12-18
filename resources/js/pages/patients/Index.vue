<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Plus, Search } from '@lucide/vue';
import { useDebounceFn } from '@vueuse/core';
import { onMounted, ref } from 'vue';
import PatientDialog from '@/components/patients/PatientDialog.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index, show } from '@/routes/patients';
import type { Paginated, Patient } from '@/types/plan';

const props = defineProps<{
    patients: Paginated<Patient>;
    filters: { search: string };
    languages: Record<string, string>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Patients', href: index() }],
    },
});

const search = ref(props.filters.search);
const creating = ref(false);

const runSearch = useDebounceFn(() => {
    router.get(index().url, search.value ? { search: search.value } : {}, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}, 300);

onMounted(() => {
    // "New treatment plan" on the dashboard opens this page with ?new=1.
    if (new URLSearchParams(window.location.search).has('new')) {
        creating.value = true;
    }
});
</script>

<template>
    <Head title="Patients" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold tracking-tight">Patients</h1>
                <p class="text-sm text-muted-foreground">
                    Open a patient to create or continue a treatment plan.
                </p>
            </div>
            <Button @click="creating = true">
                <Plus class="size-4" />
                New patient
            </Button>
        </div>

        <div class="relative max-w-sm">
            <Search class="absolute top-2.5 left-3 size-4 text-muted-foreground" />
            <Input v-model="search" class="pl-9" placeholder="Search by name, email or phone" @input="runSearch" />
        </div>

        <div class="overflow-hidden rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border">
            <table class="w-full text-sm">
                <thead class="border-b bg-muted/40 text-left text-xs text-muted-foreground">
                    <tr>
                        <th class="px-4 py-2.5 font-medium">Name</th>
                        <th class="hidden px-4 py-2.5 font-medium md:table-cell">Contact</th>
                        <th class="hidden px-4 py-2.5 font-medium sm:table-cell">Country</th>
                        <th class="px-4 py-2.5 font-medium">Language</th>
                        <th class="px-4 py-2.5 text-right font-medium">Plans</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-if="!patients.data.length">
                        <td colspan="5" class="px-4 py-10 text-center text-muted-foreground">
                            {{ filters.search ? 'No patients match your search.' : 'No patients yet.' }}
                        </td>
                    </tr>
                    <tr
                        v-for="patient in patients.data"
                        :key="patient.id"
                        class="cursor-pointer hover:bg-muted/50"
                        @click="router.visit(show(patient.id).url)"
                    >
                        <td class="px-4 py-3">
                            <Link :href="show(patient.id)" class="font-medium" @click.stop>
                                {{ patient.full_name }}
                            </Link>
                        </td>
                        <td class="hidden px-4 py-3 text-muted-foreground md:table-cell">
                            {{ patient.phone || patient.email || '—' }}
                        </td>
                        <td class="hidden px-4 py-3 text-muted-foreground sm:table-cell">
                            {{ patient.country || '—' }}
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">{{ languages[patient.language] }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ patient.plans_count }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-if="patients.last_page > 1" class="flex items-center justify-between text-sm text-muted-foreground">
            <span>{{ patients.from }}–{{ patients.to }} of {{ patients.total }}</span>
            <div class="flex gap-2">
                <Button variant="outline" size="sm" :disabled="!patients.prev_page_url" @click="patients.prev_page_url && router.visit(patients.prev_page_url, { preserveState: true })">
                    <ChevronLeft class="size-4" />
                </Button>
                <Button variant="outline" size="sm" :disabled="!patients.next_page_url" @click="patients.next_page_url && router.visit(patients.next_page_url, { preserveState: true })">
                    <ChevronRight class="size-4" />
                </Button>
            </div>
        </div>

        <PatientDialog v-model:open="creating" :languages="languages" />
    </div>
</template>
