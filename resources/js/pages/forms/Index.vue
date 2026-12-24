<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, ClipboardPen, Search } from '@lucide/vue';
import { useDebounceFn } from '@vueuse/core';
import { ref } from 'vue';
import StartFormDialog from '@/components/forms/StartFormDialog.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate } from '@/lib/format';
import { FORM_LABELS } from '@/lib/labels';
import { index, show } from '@/routes/forms';
import type { FormRow } from '@/types/forms';
import type { Paginated } from '@/types/plan';

const props = defineProps<{
    forms: Paginated<FormRow>;
    filters: { search: string };
    patients: { id: number; name: string; birth_date: string | null }[];
    languages: Record<string, string>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Medical forms', href: index() }],
    },
});

const search = ref(props.filters.search);
const starting = ref(false);

const runSearch = useDebounceFn(() => {
    router.get(index().url, search.value ? { search: search.value } : {}, {
        only: ['forms', 'filters'],
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}, 300);
</script>

<template>
    <Head title="Medical forms" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold tracking-tight">
                    Medical forms
                </h1>
                <p class="text-sm text-muted-foreground">
                    Medical history and consent, filled in and signed by the
                    patient on the tablet.
                </p>
            </div>
            <Button @click="starting = true">
                <ClipboardPen class="size-4" />
                Fill in a form
            </Button>
        </div>

        <div class="relative max-w-sm">
            <Search
                class="absolute top-2.5 left-3 size-4 text-muted-foreground"
            />
            <Input
                v-model="search"
                class="pl-9"
                placeholder="Search by patient name"
                aria-label="Search by patient name"
                @input="runSearch"
            />
        </div>

        <div
            class="overflow-hidden rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
        >
            <table class="w-full text-sm">
                <thead
                    class="border-b bg-muted/40 text-left text-xs text-muted-foreground"
                >
                    <tr>
                        <th class="px-4 py-2.5 font-medium">Patient</th>
                        <th class="px-4 py-2.5 font-medium">Form</th>
                        <th
                            class="hidden px-4 py-2.5 font-medium sm:table-cell"
                        >
                            Language
                        </th>
                        <th class="px-4 py-2.5 text-right font-medium">
                            Signed
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-if="!forms.data.length">
                        <td
                            colspan="4"
                            class="px-4 py-10 text-center text-muted-foreground"
                        >
                            {{
                                filters.search
                                    ? 'No forms match your search.'
                                    : 'No signed forms yet.'
                            }}
                        </td>
                    </tr>
                    <tr
                        v-for="form in forms.data"
                        :key="form.id"
                        class="cursor-pointer hover:bg-muted/50"
                        @click="router.visit(show(form.id).url)"
                    >
                        <td class="px-4 py-3">
                            <Link
                                :href="show(form.id)"
                                class="font-medium"
                                @click.stop
                            >
                                {{ form.patient?.name }}
                            </Link>
                        </td>
                        <td class="px-4 py-3">{{ FORM_LABELS[form.type] }}</td>
                        <td
                            class="hidden px-4 py-3 text-muted-foreground sm:table-cell"
                        >
                            {{ languages[form.language] }}
                        </td>
                        <td
                            class="px-4 py-3 text-right text-muted-foreground tabular-nums"
                        >
                            {{ formatDate(form.signed_date) }},
                            {{ form.signed_time }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div
            v-if="forms.last_page > 1"
            class="flex items-center justify-between text-sm text-muted-foreground"
        >
            <span>{{ forms.from }}–{{ forms.to }} of {{ forms.total }}</span>
            <div class="flex gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!forms.prev_page_url"
                    @click="
                        forms.prev_page_url && router.visit(forms.prev_page_url)
                    "
                >
                    <ChevronLeft class="size-4" />
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!forms.next_page_url"
                    @click="
                        forms.next_page_url && router.visit(forms.next_page_url)
                    "
                >
                    <ChevronRight class="size-4" />
                </Button>
            </div>
        </div>

        <StartFormDialog v-model:open="starting" :patients="patients" />
    </div>
</template>
