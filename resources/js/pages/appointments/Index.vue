<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    Bell,
    BellOff,
    Check,
    ChevronLeft,
    ChevronRight,
    Clock,
    FlaskConical,
    Pencil,
    Phone,
    Plus,
    RotateCcw,
    Send,
    Trash2,
    X,
} from '@lucide/vue';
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
import { Textarea } from '@/components/ui/textarea';
import { useReminderPreview } from '@/composables/useReminderPreview';
import { destroy, index, remind, store, update } from '@/routes/appointments';
import { edit as editClinic } from '@/routes/clinic';

interface Reminder {
    id: number;
    status: 'pending' | 'sending' | 'sent' | 'failed' | 'skipped';
    send_at: string;
    sent_at: string | null;
    channel: string | null;
    error: string | null;
}

interface Appointment {
    id: number;
    patient_id: number | null;
    name: string;
    phone: string;
    language: string;
    date: string;
    time: string;
    duration_minutes: number;
    reason: string | null;
    notes: string | null;
    status: 'scheduled' | 'cancelled' | 'done';
    message: string;
    reminders: Reminder[];
}

const props = defineProps<{
    appointments: Appointment[];
    from: string;
    today: string;
    patients: { id: number; name: string; phone: string | null; language: string }[];
    languages: Record<string, string>;
    reminders: {
        enabled: boolean;
        hours: number[];
        test_mode: boolean;
        channel: string;
        sender: string | null;
        needs_sender: boolean;
        sender_type: 'name' | 'number' | 'test';
        sender_name: string;
    };
    defaultLanguage: string;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Appointments', href: index() }],
    },
});

// --- Dates (plain YYYY-MM-DD strings, so the browser's time zone never matters) ---

function addDays(date: string, days: number): string {
    const [y, m, d] = date.split('-').map(Number);

    return new Date(Date.UTC(y, m - 1, d + days)).toISOString().slice(0, 10);
}

function label(date: string, options: Intl.DateTimeFormatOptions): string {
    const [y, m, d] = date.split('-').map(Number);

    return new Intl.DateTimeFormat('en-GB', { ...options, timeZone: 'UTC' }).format(new Date(Date.UTC(y, m - 1, d)));
}

const days = computed(() =>
    Array.from({ length: 7 }, (_, i) => {
        const date = addDays(props.from, i);

        return {
            date,
            title: label(date, { weekday: 'long', day: 'numeric', month: 'long' }),
            isToday: date === props.today,
            items: props.appointments.filter((a) => a.date === date),
        };
    }),
);

const rangeLabel = computed(
    () => `${label(props.from, { day: 'numeric', month: 'short' })} – ${label(addDays(props.from, 6), { day: 'numeric', month: 'short', year: 'numeric' })}`,
);

function goTo(date: string): void {
    router.get(index({ query: { from: date } }).url, {}, { preserveScroll: true, preserveState: true });
}

const hoursLabel = computed(() =>
    props.reminders.hours.map((h) => (h % 24 === 0 ? `${h / 24} day${h === 24 ? '' : 's'}` : `${h} h`)).join(' and '),
);

// --- Form --------------------------------------------------------------------------

const dialogOpen = ref(false);
const editing = ref<Appointment | null>(null);

const form = useForm({
    patient_id: null as number | null,
    name: '',
    phone: '',
    language: props.defaultLanguage,
    date: props.today,
    time: '10:00',
    duration_minutes: 30,
    reason: '',
    notes: '',
    status: 'scheduled' as Appointment['status'],
});

// Live preview of the reminder for this patient (same text the server will send).
const { preview: messagePreview, loading: previewLoading } = useReminderPreview(() =>
    dialogOpen.value && /^\d{4}-\d{2}-\d{2}$/.test(form.date) && /^\d{2}:\d{2}$/.test(form.time)
        ? { language: form.language, name: form.name || null, date: form.date, time: form.time }
        : null,
);


function openForm(appointment: Appointment | null, date?: string): void {
    editing.value = appointment;
    form.clearErrors();
    form.patient_id = appointment?.patient_id ?? null;
    form.name = appointment?.name ?? '';
    form.phone = appointment?.phone ?? '';
    form.language = appointment?.language ?? props.defaultLanguage;
    form.date = appointment?.date ?? date ?? props.today;
    form.time = appointment?.time ?? '10:00';
    form.duration_minutes = appointment?.duration_minutes ?? 30;
    form.reason = appointment?.reason ?? '';
    form.notes = appointment?.notes ?? '';
    form.status = appointment?.status ?? 'scheduled';
    dialogOpen.value = true;
}

// Picking an existing patient fills in the name, phone and language.
function pickPatient(id: unknown): void {
    const patient = props.patients.find((p) => p.id === Number(id));
    form.patient_id = patient?.id ?? null;

    if (patient) {
        form.name = patient.name;
        form.phone = patient.phone ?? form.phone;
        form.language = patient.language;
    }
}

function submit(): void {
    const options = { preserveScroll: true, onSuccess: () => (dialogOpen.value = false) };

    if (editing.value) {
        form.put(update(editing.value.id).url, options);
    } else {
        form.post(store().url, options);
    }
}

// --- Row actions -----------------------------------------------------------------

function setStatus(appointment: Appointment, status: Appointment['status']): void {
    router.put(
        update(appointment.id).url,
        {
            ...appointment,
            reason: appointment.reason ?? '',
            notes: appointment.notes ?? '',
            status,
        } as unknown as Record<string, string | number>,
        { preserveScroll: true },
    );
}

function remove(appointment: Appointment): void {
    if (confirm(`Delete the appointment of ${appointment.name}?`)) {
        router.delete(destroy(appointment.id).url, { preserveScroll: true });
    }
}

function sendNow(appointment: Appointment): void {
    if (confirm(`Send the reminder to ${appointment.name} now?`)) {
        router.post(remind(appointment.id).url, {}, { preserveScroll: true });
    }
}

const reminderStyle: Record<Reminder['status'], string> = {
    pending: 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
    sending: 'bg-blue-50 text-blue-700',
    sent: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
    failed: 'bg-red-50 text-red-700 dark:bg-red-950 dark:text-red-300',
    skipped: 'bg-slate-100 text-slate-500 line-through',
};

function reminderText(reminder: Reminder, appointment: Appointment): string {
    const when = reminder.sent_at ?? reminder.send_at;
    const [date, time] = when.split(' ');
    const day = date === appointment.date ? 'same day' : label(date, { day: 'numeric', month: 'short' });

    switch (reminder.status) {
        case 'sent':
            return `Sent ${day} ${time}${reminder.channel === 'test' ? ' (test)' : ''}`;
        case 'failed':
            return `Failed ${day} ${time}`;
        case 'skipped':
            return `Skipped`;
        default:
            return `Will send ${day} ${time}`;
    }
}
</script>

<template>
    <Head title="Appointments" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold tracking-tight">Appointments</h1>
                <p class="text-sm text-muted-foreground">
                    Write down appointments made by phone. Patients get a reminder message automatically.
                </p>
            </div>
            <Button @click="openForm(null)"><Plus class="size-4" />New appointment</Button>
        </div>

        <!-- How reminders are sent -->
        <div
            v-if="!reminders.enabled"
            class="flex items-center gap-2 rounded-lg border bg-muted/40 px-4 py-3 text-sm"
        >
            <BellOff class="size-4 shrink-0" />
            Reminders are switched off.
            <Link :href="editClinic()" class="ml-auto font-medium underline underline-offset-4">Settings</Link>
        </div>
        <div
            v-else-if="reminders.needs_sender"
            class="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900 dark:border-red-900 dark:bg-red-950 dark:text-red-200"
        >
            <BellOff class="mt-0.5 size-4 shrink-0" />
            <span>
                <b>Reminders can't be sent yet:</b> add the number that sends them.
                <Link :href="editClinic()" class="font-medium underline underline-offset-4">Clinic settings → Appointment reminders</Link>
            </span>
        </div>
        <div
            v-else-if="reminders.test_mode"
            class="flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200"
        >
            <FlaskConical class="mt-0.5 size-4 shrink-0" />
            <span>
                <b>Test mode:</b> reminders are created {{ hoursLabel }} before each appointment and recorded,
                but no message reaches the phone yet. Connect SMS or WhatsApp to send them for real.
                <Link :href="editClinic()" class="font-medium underline underline-offset-4">Reminder settings</Link>
            </span>
        </div>
        <div
            v-else
            class="flex flex-wrap items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200"
        >
            <Bell class="size-4 shrink-0" />
            Reminders are sent automatically by {{ reminders.channel === 'whatsapp' ? 'WhatsApp' : 'SMS' }}<template v-if="reminders.sender_type === 'name'">
                as “{{ reminders.sender_name }}”</template><template v-else-if="reminders.sender">
                from {{ reminders.sender }}</template>, {{ hoursLabel }} before each appointment.
            <Link :href="editClinic()" class="ml-auto font-medium underline underline-offset-4">Settings</Link>
        </div>

        <!-- Week navigation -->
        <div class="flex flex-wrap items-center gap-2">
            <Button variant="outline" size="sm" @click="goTo(addDays(from, -7))"><ChevronLeft class="size-4" /></Button>
            <Button variant="outline" size="sm" :disabled="from === today" @click="goTo(today)">Today</Button>
            <Button variant="outline" size="sm" @click="goTo(addDays(from, 7))"><ChevronRight class="size-4" /></Button>
            <span class="ml-1 text-sm font-medium">{{ rangeLabel }}</span>
            <Input
                type="date"
                class="ml-auto h-8 w-40"
                :model-value="from"
                @update:model-value="(value) => value && goTo(String(value))"
            />
        </div>

        <!-- Days -->
        <div class="space-y-3">
            <section
                v-for="day in days"
                :key="day.date"
                class="rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
            >
                <div class="flex items-center justify-between border-b px-4 py-2">
                    <h2 class="text-sm font-medium">
                        {{ day.title }}
                        <span v-if="day.isToday" class="ml-2 rounded-full bg-primary px-2 py-0.5 text-xs text-primary-foreground">Today</span>
                    </h2>
                    <Button size="sm" variant="ghost" class="h-7" @click="openForm(null, day.date)">
                        <Plus class="size-3.5" />Add
                    </Button>
                </div>

                <p v-if="!day.items.length" class="px-4 py-3 text-sm text-muted-foreground">No appointments.</p>

                <div v-else class="divide-y">
                    <div
                        v-for="appointment in day.items"
                        :key="appointment.id"
                        class="flex flex-wrap items-start gap-x-4 gap-y-2 px-4 py-3 text-sm"
                        :class="{ 'opacity-60': appointment.status !== 'scheduled' }"
                    >
                        <div class="w-20 shrink-0">
                            <div class="text-base font-semibold tabular-nums" :class="{ 'line-through': appointment.status === 'cancelled' }">
                                {{ appointment.time }}
                            </div>
                            <div class="flex items-center gap-1 text-xs text-muted-foreground">
                                <Clock class="size-3" />{{ appointment.duration_minutes }} min
                            </div>
                        </div>

                        <div class="min-w-48 flex-1 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-medium">{{ appointment.name }}</span>
                                <span v-if="appointment.status === 'cancelled'" class="rounded-full bg-red-50 px-2 py-0.5 text-xs text-red-700">Cancelled</span>
                                <span v-if="appointment.status === 'done'" class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs text-emerald-700">Done</span>
                            </div>
                            <div class="flex flex-wrap gap-x-3 text-xs text-muted-foreground">
                                <a :href="`tel:${appointment.phone}`" class="inline-flex items-center gap-1 hover:text-foreground">
                                    <Phone class="size-3" />{{ appointment.phone }}
                                </a>
                                <span>{{ languages[appointment.language] }}</span>
                                <span v-if="appointment.reason">{{ appointment.reason }}</span>
                            </div>
                            <div v-if="appointment.reminders.length" class="flex flex-wrap gap-1.5 pt-1">
                                <span
                                    v-for="reminder in appointment.reminders"
                                    :key="reminder.id"
                                    class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs"
                                    :class="reminderStyle[reminder.status]"
                                    :title="reminder.error ?? appointment.message"
                                >
                                    <Check v-if="reminder.status === 'sent'" class="size-3" />
                                    <X v-else-if="reminder.status === 'failed'" class="size-3" />
                                    <Bell v-else class="size-3" />
                                    {{ reminderText(reminder, appointment) }}
                                </span>
                            </div>
                            <p
                                v-else-if="appointment.status === 'scheduled' && reminders.enabled"
                                class="pt-1 text-xs text-muted-foreground"
                            >
                                No reminder planned (the appointment is too soon). Use "send now" if needed.
                            </p>
                        </div>

                        <div class="flex gap-1">
                            <Button v-if="appointment.status === 'scheduled'" size="sm" variant="ghost" class="h-8" title="Send the reminder now" @click="sendNow(appointment)">
                                <Send class="size-4" />
                            </Button>
                            <Button size="sm" variant="ghost" class="h-8" title="Edit" @click="openForm(appointment)">
                                <Pencil class="size-4" />
                            </Button>
                            <Button
                                v-if="appointment.status === 'scheduled'"
                                size="sm"
                                variant="ghost"
                                class="h-8"
                                title="Cancel the appointment (no more reminders)"
                                @click="setStatus(appointment, 'cancelled')"
                            >
                                <X class="size-4" />
                            </Button>
                            <Button v-else size="sm" variant="ghost" class="h-8" title="Restore" @click="setStatus(appointment, 'scheduled')">
                                <RotateCcw class="size-4" />
                            </Button>
                            <Button size="sm" variant="ghost" class="h-8 text-destructive" title="Delete" @click="remove(appointment)">
                                <Trash2 class="size-4" />
                            </Button>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <Dialog v-model:open="dialogOpen">
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                <form class="space-y-4" @submit.prevent="submit">
                    <DialogHeader>
                        <DialogTitle>{{ editing ? 'Edit appointment' : 'New appointment' }}</DialogTitle>
                        <DialogDescription>
                            The reminder goes to this phone number, in the chosen language.
                        </DialogDescription>
                    </DialogHeader>

                    <div v-if="patients.length" class="grid gap-1.5">
                        <Label>Existing patient (optional)</Label>
                        <NativeSelect :model-value="form.patient_id ?? ''" @update:model-value="pickPatient">
                            <option value="">— New / not in the list —</option>
                            <option v-for="patient in patients" :key="patient.id" :value="patient.id">{{ patient.name }}</option>
                        </NativeSelect>
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="appointment-name">Name</Label>
                        <Input id="appointment-name" v-model="form.name" required />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid grid-cols-[1fr_9rem] gap-3">
                        <div class="grid gap-1.5">
                            <Label for="appointment-phone">Phone (mobile)</Label>
                            <Input id="appointment-phone" v-model="form.phone" type="tel" required placeholder="069 123 4567 or +39 333 …" />
                            <InputError :message="form.errors.phone" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Message language</Label>
                            <NativeSelect v-model="form.language">
                                <option v-for="(name, code) in languages" :key="code" :value="code">{{ name }}</option>
                            </NativeSelect>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div class="grid gap-1.5">
                            <Label for="appointment-date">Date</Label>
                            <Input id="appointment-date" v-model="form.date" type="date" required />
                            <InputError :message="form.errors.date" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="appointment-time">Time</Label>
                            <Input id="appointment-time" v-model="form.time" type="time" step="300" required />
                            <InputError :message="form.errors.time" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Duration</Label>
                            <NativeSelect v-model="form.duration_minutes">
                                <option v-for="minutes in [15, 30, 45, 60, 90, 120, 180]" :key="minutes" :value="minutes">{{ minutes }} min</option>
                            </NativeSelect>
                        </div>
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="appointment-reason">Reason (optional)</Label>
                        <Input id="appointment-reason" v-model="form.reason" placeholder="e.g. Check-up, implant control" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="appointment-notes">Notes for the clinic (optional)</Label>
                        <Textarea id="appointment-notes" v-model="form.notes" rows="2" />
                    </div>

                    <div v-if="editing" class="grid gap-1.5">
                        <Label>Status</Label>
                        <NativeSelect v-model="form.status">
                            <option value="scheduled">Scheduled</option>
                            <option value="done">Done</option>
                            <option value="cancelled">Cancelled</option>
                        </NativeSelect>
                    </div>

                    <div v-if="reminders.enabled" class="space-y-2 rounded-lg border bg-muted/40 p-3">
                        <div class="flex items-center justify-between gap-2 text-xs text-muted-foreground">
                            <span class="inline-flex items-center gap-1 font-medium text-foreground">
                                <Bell class="size-3.5" />SMS the patient will get
                            </span>
                            <span v-if="messagePreview">from <b class="text-foreground">{{ messagePreview.sender }}</b></span>
                        </div>
                        <div
                            class="rounded-2xl rounded-bl-sm bg-background px-3 py-2 text-sm leading-snug shadow-xs"
                            :class="{ 'opacity-60': previewLoading }"
                        >
                            {{ messagePreview?.message ?? '…' }}
                        </div>
                        <div v-if="messagePreview" class="flex flex-wrap gap-x-3 gap-y-1 text-xs text-muted-foreground">
                            <span v-if="messagePreview.send_times.length">
                                Will be sent: <b class="text-foreground">{{ messagePreview.send_times.join(' and ') }}</b>
                            </span>
                            <span v-else>No automatic reminder (too soon) — use “send now” after saving.</span>
                            <span>{{ messagePreview.sms }} SMS</span>
                        </div>
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="secondary" @click="dialogOpen = false">Close</Button>
                        <Button type="submit" :disabled="form.processing">Save</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
