<script setup lang="ts">
// Create or edit a patient.
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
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
import { Textarea } from '@/components/ui/textarea';
import { store, update } from '@/routes/patients';
import type { Patient } from '@/types/plan';

const props = defineProps<{
    patient?: Patient | null;
    languages: Record<string, string>;
}>();

const open = defineModel<boolean>('open', { default: false });

const blank = () => ({
    salutation: props.patient?.salutation ?? '',
    first_name: props.patient?.first_name ?? '',
    last_name: props.patient?.last_name ?? '',
    email: props.patient?.email ?? '',
    phone: props.patient?.phone ?? '',
    country: props.patient?.country ?? '',
    language: props.patient?.language ?? 'en',
    birth_date: props.patient?.birth_date ?? '',
    notes: props.patient?.notes ?? '',
});

const form = useForm(blank());

watch(open, (isOpen) => {
    if (isOpen) {
        form.defaults(blank());
        form.reset();
        form.clearErrors();
    }
});

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    };

    if (props.patient) {
        form.put(update(props.patient.id).url, options);
    } else {
        form.post(store().url, options);
    }
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-lg">
            <form class="space-y-5" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>{{ patient ? 'Edit patient' : 'New patient' }}</DialogTitle>
                    <DialogDescription>
                        The plan will be written in the patient's language.
                    </DialogDescription>
                </DialogHeader>

                <div class="grid grid-cols-[6rem_1fr_1fr] gap-3">
                    <div class="grid gap-1.5">
                        <Label for="salutation">Title</Label>
                        <NativeSelect id="salutation" v-model="form.salutation">
                            <option value="">—</option>
                            <option value="mr">Mr.</option>
                            <option value="mrs">Mrs.</option>
                            <option value="ms">Ms.</option>
                            <option value="dr">Dr.</option>
                        </NativeSelect>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="first_name">First name</Label>
                        <Input id="first_name" v-model="form.first_name" required v-focus />
                        <InputError :message="form.errors.first_name" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="last_name">Last name</Label>
                        <Input id="last_name" v-model="form.last_name" required />
                        <InputError :message="form.errors.last_name" />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-1.5">
                        <Label for="phone">Phone / WhatsApp</Label>
                        <Input id="phone" v-model="form.phone" placeholder="+44 7700 900123" />
                        <InputError :message="form.errors.phone" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="email">Email</Label>
                        <Input id="email" v-model="form.email" type="email" />
                        <InputError :message="form.errors.email" />
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div class="grid gap-1.5">
                        <Label for="language">Language</Label>
                        <NativeSelect id="language" v-model="form.language">
                            <option v-for="(label, code) in languages" :key="code" :value="code">
                                {{ label }}
                            </option>
                        </NativeSelect>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="country">Country</Label>
                        <Input id="country" v-model="form.country" placeholder="Italy" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="birth_date">Date of birth</Label>
                        <Input id="birth_date" v-model="form.birth_date" type="date" />
                        <InputError :message="form.errors.birth_date" />
                    </div>
                </div>

                <div class="grid gap-1.5">
                    <Label for="notes">Notes (only for the clinic)</Label>
                    <Textarea id="notes" v-model="form.notes" rows="3" />
                </div>

                <DialogFooter>
                    <Button type="button" variant="secondary" @click="open = false">Cancel</Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ patient ? 'Save' : 'Add patient' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
