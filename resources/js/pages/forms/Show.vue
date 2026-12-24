<script setup lang="ts">
// A signed form, as the patient signed it or translated for the clinic.
import { Head, Link, router } from '@inertiajs/vue3';
import { Printer, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import SignedForm from '@/components/forms/SignedForm.vue';
import { Button } from '@/components/ui/button';
import { NativeSelect } from '@/components/ui/native-select';
import { formatDate } from '@/lib/format';
import { FORM_LABELS } from '@/lib/labels';
import { destroy, index, show } from '@/routes/forms';
import { show as showPatient } from '@/routes/patients';
import type {
    FormAnswers,
    FormClinic,
    FormDocument,
    FormRow,
} from '@/types/forms';

type Props = {
    form: FormRow & {
        patient: { id: number; name: string };
        answers: FormAnswers;
    };
    documents: Record<string, FormDocument>;
    clinic: FormClinic;
    languages: Record<string, string>;
};

const props = defineProps<Props>();

defineOptions({
    layout: (page: Props) => ({
        breadcrumbs: [
            { title: 'Medical forms', href: index() },
            { title: page.form.patient.name, href: show(page.form.id) },
        ],
    }),
});

const language = ref(props.form.language);

function print(): void {
    window.print();
}

function remove(): void {
    if (
        confirm(
            `Delete this signed form of ${props.form.patient.name}? This cannot be undone.`,
        )
    ) {
        router.delete(destroy(props.form.id).url);
    }
}
</script>

<template>
    <Head :title="`${FORM_LABELS[form.type]} – ${form.patient.name}`" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6 print:p-0">
        <div
            class="flex flex-wrap items-start justify-between gap-3 print:hidden"
        >
            <div>
                <h1 class="text-xl font-semibold tracking-tight">
                    {{ FORM_LABELS[form.type] }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    <Link
                        :href="showPatient(form.patient.id)"
                        class="font-medium text-foreground underline-offset-4 hover:underline"
                        >{{ form.patient.name }}</Link
                    >
                    · signed {{ formatDate(form.signed_date) }},
                    {{ form.signed_time }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <NativeSelect
                    v-model="language"
                    class="w-auto"
                    aria-label="Language"
                >
                    <option
                        v-for="(label, code) in languages"
                        :key="code"
                        :value="code"
                    >
                        {{ label
                        }}{{ code === form.language ? ' (signed)' : '' }}
                    </option>
                </NativeSelect>
                <Button variant="outline" @click="print">
                    <Printer class="size-4" />Print / PDF
                </Button>
                <Button
                    variant="ghost"
                    class="text-destructive"
                    title="Delete"
                    @click="remove"
                >
                    <Trash2 class="size-4" />
                </Button>
            </div>
        </div>

        <p
            v-if="language !== form.language"
            class="mx-auto w-full max-w-[210mm] text-sm text-muted-foreground"
        >
            This is a translation. Signed version:
            {{ languages[form.language] }}. What the patient wrote is not
            translated.
        </p>

        <SignedForm
            :doc="documents[language]"
            :answers="form.answers"
            :clinic="clinic"
            :language="language"
            :signed-date="form.signed_date"
        />
    </div>
</template>
