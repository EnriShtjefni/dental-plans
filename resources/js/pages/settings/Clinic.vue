<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ImagePlus, Send, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import SmsPreview from '@/components/reminders/SmsPreview.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import { useReminderPreview } from '@/composables/useReminderPreview';
import { edit, update } from '@/routes/clinic';
import { test as testReminder } from '@/routes/reminders';

type Texts = Record<string, string>;

// Kept out of the template: a literal URL there confuses vue-tsc's template type checking.
const WEBSITE_PLACEHOLDER = 'https://';

const props = defineProps<{
    clinic: {
        name: string;
        brand_color: string;
        phone: string | null;
        whatsapp: string | null;
        email: string | null;
        website: string | null;
        address: string | null;
        city: string | null;
        country: string | null;
        currency: string;
        default_language: string;
        timezone: string;
        phone_prefix: string;
        reminders_enabled: boolean;
        reminder_sender: string | null;
        reminder_channel: 'sms' | 'whatsapp';
        sms_sender_name: string | null;
        reminder_hours: number[];
        reminder_text: Texts | null;
        exchange_rates: Record<string, number>;
        welcome_text: Texts | null;
        about_text: Texts | null;
        warranty_text: Texts | null;
        payment_text: Texts | null;
        logo_url: string | null;
    };
    languages: Record<string, string>;
    currencies: Record<string, string>;
    defaults: Record<string, { welcome_text: string; warranty_text: string; reminder_text: string }>;
    reminderHourOptions: number[];
    suggestedSenderName: string;
    senderType: 'name' | 'number' | 'test';
    timezones: string[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Clinic settings', href: edit() }],
    },
});

const allLanguages = (texts: Texts | null): Texts =>
    Object.fromEntries(Object.keys(props.languages).map((code) => [code, texts?.[code] ?? '']));

const form = useForm({
    name: props.clinic.name,
    brand_color: props.clinic.brand_color,
    phone: props.clinic.phone ?? '',
    whatsapp: props.clinic.whatsapp ?? '',
    email: props.clinic.email ?? '',
    website: props.clinic.website ?? '',
    address: props.clinic.address ?? '',
    city: props.clinic.city ?? '',
    country: props.clinic.country ?? '',
    currency: props.clinic.currency,
    default_language: props.clinic.default_language,
    exchange_rates: { ...props.clinic.exchange_rates } as Record<string, number | string>,
    welcome_text: allLanguages(props.clinic.welcome_text),
    about_text: allLanguages(props.clinic.about_text),
    warranty_text: allLanguages(props.clinic.warranty_text),
    payment_text: allLanguages(props.clinic.payment_text),
    reminder_text: allLanguages(props.clinic.reminder_text),
    timezone: props.clinic.timezone,
    phone_prefix: props.clinic.phone_prefix,
    reminders_enabled: props.clinic.reminders_enabled,
    reminder_sender: props.clinic.reminder_sender ?? '',
    reminder_channel: props.clinic.reminder_channel ?? 'sms',
    sms_sender_name: props.clinic.sms_sender_name ?? '',
    reminder_hours: [...props.clinic.reminder_hours] as number[],
    logo: null as File | null,
    remove_logo: false,
});

const textLanguage = ref('en');
const logoPreview = ref<string | null>(props.clinic.logo_url);
const otherCurrencies = computed(() => Object.keys(props.currencies).filter((code) => code !== form.currency));

const textFields = [
    { key: 'welcome_text', label: 'Welcome message', hint: 'First thing the patient reads.' },
    { key: 'warranty_text', label: 'Warranty', hint: 'Your warranty conditions.' },
    { key: 'payment_text', label: 'Payment', hint: 'Deposit, accepted payment methods, bank details…' },
    { key: 'about_text', label: 'About us', hint: 'A few words about your clinic and team.' },
] as const;

// --- Reminder preview and test SMS ---------------------------------------------

const reminderLanguage = ref(props.clinic.default_language);
const testPhone = ref('');
const testing = ref(false);

const { preview: reminderPreview, loading: previewLoading } = useReminderPreview(() => ({
    language: reminderLanguage.value,
    template: form.reminder_text[reminderLanguage.value] ?? '',
    sender_name: form.sms_sender_name,
    sender_number: form.reminder_sender,
    clinic_name: form.name,
    phone: form.phone || form.whatsapp,
}));

function sendTest(): void {
    testing.value = true;
    router.post(
        testReminder().url,
        { phone: testPhone.value, language: reminderLanguage.value },
        { preserveScroll: true, onFinish: () => (testing.value = false) },
    );
}

const hourLabel = (hours: number) => (hours >= 24 ? `${hours / 24} day${hours === 24 ? '' : 's'} before` : `${hours} hour${hours === 1 ? '' : 's'} before`);

function toggleHour(hours: number): void {
    form.reminder_hours = form.reminder_hours.includes(hours)
        ? form.reminder_hours.filter((h) => h !== hours)
        : [...form.reminder_hours, hours].sort((a, b) => b - a);
}

function pickLogo(event: Event): void {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    form.logo = file;
    form.remove_logo = false;
    logoPreview.value = file ? URL.createObjectURL(file) : props.clinic.logo_url;
}

function removeLogo(): void {
    form.logo = null;
    form.remove_logo = true;
    logoPreview.value = null;
}

function submit(): void {
    form.post(update().url, { forceFormData: true, preserveScroll: true });
}
</script>

<template>
    <Head title="Clinic settings" />

    <h1 class="sr-only">Clinic settings</h1>

    <form class="space-y-10" @submit.prevent="submit">
        <div class="space-y-6">
            <Heading variant="small" title="Clinic" description="Shown on every treatment plan you send" />

            <div class="grid gap-2">
                <Label for="name">Clinic name</Label>
                <Input id="name" v-model="form.name" required />
                <InputError :message="form.errors.name" />
            </div>

            <div class="flex items-center gap-4">
                <div class="flex size-20 items-center justify-center overflow-hidden rounded-lg border bg-white">
                    <img v-if="logoPreview" :src="logoPreview" alt="Logo" class="max-h-full max-w-full object-contain" />
                    <ImagePlus v-else class="size-6 text-muted-foreground" />
                </div>
                <div class="space-y-2">
                    <Label for="logo">Logo</Label>
                    <div class="flex gap-2">
                        <Input id="logo" type="file" accept="image/*" class="max-w-56" @change="pickLogo" />
                        <Button v-if="logoPreview" type="button" variant="ghost" size="sm" @click="removeLogo"><Trash2 class="size-4" /></Button>
                    </div>
                    <InputError :message="form.errors.logo" />
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="brand_color">Brand colour</Label>
                <div class="flex items-center gap-3">
                    <input id="brand_color" v-model="form.brand_color" type="color" class="h-9 w-14 cursor-pointer rounded border bg-transparent" />
                    <Input v-model="form.brand_color" class="w-32 font-mono" />
                    <span class="text-xs text-muted-foreground">Use a dark colour: white text is written on it.</span>
                </div>
                <InputError :message="form.errors.brand_color" />
            </div>
        </div>

        <div class="space-y-6">
            <Heading variant="small" title="Contact" description="Patients can call, email or WhatsApp you from their plan" />
            <div class="grid grid-cols-2 gap-4">
                <div class="grid gap-2">
                    <Label for="whatsapp">WhatsApp number</Label>
                    <Input id="whatsapp" v-model="form.whatsapp" placeholder="+355 69 123 4567" />
                    <InputError :message="form.errors.whatsapp" />
                </div>
                <div class="grid gap-2">
                    <Label for="phone">Phone</Label>
                    <Input id="phone" v-model="form.phone" placeholder="+355 4 123 456" />
                </div>
                <div class="grid gap-2">
                    <Label for="email">Email</Label>
                    <Input id="email" v-model="form.email" type="email" />
                    <InputError :message="form.errors.email" />
                </div>
                <div class="grid gap-2">
                    <Label for="website">Website</Label>
                    <Input id="website" v-model="form.website" type="url" :placeholder="WEBSITE_PLACEHOLDER" />
                    <InputError :message="form.errors.website" />
                </div>
                <div class="col-span-2 grid gap-2">
                    <Label for="address">Address</Label>
                    <Input id="address" v-model="form.address" />
                </div>
                <div class="grid gap-2">
                    <Label for="city">City</Label>
                    <Input id="city" v-model="form.city" placeholder="Tirana" />
                </div>
                <div class="grid gap-2">
                    <Label for="country">Country</Label>
                    <Input id="country" v-model="form.country" />
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <Heading variant="small" title="Prices" description="Your price list is in this currency. Plans can be shown in another one." />
            <div class="grid grid-cols-2 gap-4">
                <div class="grid gap-2">
                    <Label for="currency">Price-list currency</Label>
                    <NativeSelect id="currency" v-model="form.currency">
                        <option v-for="(symbol, code) in currencies" :key="code" :value="code">{{ code }} ({{ symbol }})</option>
                    </NativeSelect>
                </div>
                <div class="grid gap-2">
                    <Label for="default_language">Default patient language</Label>
                    <NativeSelect id="default_language" v-model="form.default_language">
                        <option v-for="(label, code) in languages" :key="code" :value="code">{{ label }}</option>
                    </NativeSelect>
                </div>
            </div>
            <div class="space-y-2">
                <Label>Exchange rates (1 {{ form.currency }} = …)</Label>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div v-for="code in otherCurrencies" :key="code" class="relative">
                        <Input v-model="form.exchange_rates[code]" type="number" step="0.0001" min="0" class="pr-12" />
                        <span class="pointer-events-none absolute top-2 right-3 text-xs text-muted-foreground">{{ code }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <Heading
                variant="small"
                title="Appointment reminders"
                description="Patients get an SMS automatically before each appointment. You only set this up once."
            />
            <label class="flex items-center gap-2 text-sm">
                <input v-model="form.reminders_enabled" type="checkbox" class="size-4 accent-primary" />
                Send reminders automatically
            </label>

            <template v-if="form.reminders_enabled">
                <div class="space-y-2">
                    <Label>When</Label>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="hours in reminderHourOptions"
                            :key="hours"
                            type="button"
                            class="rounded-full border px-3 py-1 text-sm transition"
                            :class="form.reminder_hours.includes(hours) ? 'border-primary bg-primary text-primary-foreground' : 'hover:bg-muted'"
                            @click="toggleHour(hours)"
                        >
                            {{ hourLabel(hours) }}
                        </button>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Most clinics use the day before plus a short one 2–3 hours before. Nothing is sent at night
                        (21:00–08:00): those go out at 19:00 the evening before.
                    </p>
                    <InputError :message="form.errors.reminder_hours" />
                </div>

                <div v-if="senderType !== 'number'" class="grid gap-2">
                    <Label for="sms_sender_name">Sender name</Label>
                    <Input id="sms_sender_name" v-model="form.sms_sender_name" maxlength="11" :placeholder="suggestedSenderName" />
                    <InputError :message="form.errors.sms_sender_name" />
                    <p class="text-xs text-muted-foreground">
                        Patients see this name instead of a number (3–11 letters or digits, no spaces). Leave empty to
                        use “{{ suggestedSenderName }}”.
                    </p>
                </div>

                <div v-else class="grid grid-cols-[1fr_10rem] gap-4">
                    <div class="grid gap-2">
                        <Label for="reminder_sender">Your number that sends the reminders</Label>
                        <Input id="reminder_sender" v-model="form.reminder_sender" type="tel" placeholder="+355 69 123 4567" />
                        <InputError :message="form.errors.reminder_sender" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="reminder_channel">Send as</Label>
                        <NativeSelect id="reminder_channel" v-model="form.reminder_channel">
                            <option value="sms">SMS</option>
                            <option value="whatsapp">WhatsApp</option>
                        </NativeSelect>
                    </div>
                    <p class="col-span-2 text-xs text-muted-foreground">
                        The phone with this number must be connected once to the sending app and stay on and online.
                    </p>
                </div>

                <div class="space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <Label for="reminder_text">Message</Label>
                        <div class="inline-flex flex-wrap rounded-lg bg-muted p-1 text-xs">
                            <button
                                v-for="(label, code) in languages"
                                :key="code"
                                type="button"
                                class="rounded-md px-2.5 py-1 font-medium"
                                :class="reminderLanguage === code ? 'bg-background shadow-sm' : 'text-muted-foreground'"
                                @click="reminderLanguage = code"
                            >
                                {{ label }}
                            </button>
                        </div>
                    </div>
                    <Textarea
                        id="reminder_text"
                        v-model="form.reminder_text[reminderLanguage]"
                        rows="3"
                        :placeholder="defaults[reminderLanguage]?.reminder_text"
                    />
                    <p class="text-xs text-muted-foreground">
                        Empty = our standard text (shown in grey). Words that are filled in for each patient:
                        <code>:name</code> <code>:date</code> <code>:time</code> <code>:clinic</code>
                        <code>:phone</code> <code>:address</code>. The number at the end is your phone from Contact.
                    </p>
                </div>

                <div class="space-y-2">
                    <div class="text-xs font-medium text-muted-foreground">
                        Preview · {{ languages[reminderLanguage] }} · appointment tomorrow at 10:00
                    </div>
                    <SmsPreview :preview="reminderPreview" :loading="previewLoading" />
                </div>

                <div class="space-y-2 rounded-lg border p-4">
                    <Label for="test_phone">Send a test SMS to your phone</Label>
                    <div class="flex gap-2">
                        <Input id="test_phone" v-model="testPhone" type="tel" placeholder="069 123 4567" />
                        <Button type="button" variant="outline" :disabled="!testPhone || testing || form.isDirty" @click="sendTest">
                            <Send class="size-4" />Send test
                        </Button>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ form.isDirty ? 'Save your changes first, then send the test.' : `Sends the ${languages[reminderLanguage]} message above.` }}
                    </p>
                </div>

                <details class="text-sm">
                    <summary class="cursor-pointer text-muted-foreground">Advanced</summary>
                    <div class="mt-3 grid grid-cols-2 gap-4">
                        <div class="grid gap-2">
                            <Label for="timezone">Clinic time zone</Label>
                            <NativeSelect id="timezone" v-model="form.timezone">
                                <option v-for="zone in timezones" :key="zone" :value="zone">{{ zone }}</option>
                            </NativeSelect>
                            <InputError :message="form.errors.timezone" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="phone_prefix">Country code for local numbers</Label>
                            <Input id="phone_prefix" v-model="form.phone_prefix" placeholder="+355" />
                            <InputError :message="form.errors.phone_prefix" />
                        </div>
                    </div>
                </details>
            </template>
        </div>

        <div class="space-y-6">
            <Heading
                variant="small"
                title="Texts for patients"
                description="Write them in each language you use. Empty fields use our default text (welcome, warranty) or are hidden."
            />
            <div class="inline-flex flex-wrap rounded-lg bg-muted p-1 text-sm">
                <button
                    v-for="(label, code) in languages"
                    :key="code"
                    type="button"
                    class="rounded-md px-3 py-1 font-medium"
                    :class="textLanguage === code ? 'bg-background shadow-sm' : 'text-muted-foreground'"
                    @click="textLanguage = code"
                >
                    {{ label }}
                </button>
            </div>
            <div v-for="field in textFields" :key="field.key" class="grid gap-2">
                <Label>{{ field.label }} <span class="font-normal text-muted-foreground">({{ languages[textLanguage] }})</span></Label>
                <Textarea
                    v-model="form[field.key][textLanguage]"
                    rows="4"
                    :placeholder="(defaults[textLanguage] as Record<string, string>)?.[field.key] ?? field.hint"
                />
                <p class="text-xs text-muted-foreground">{{ field.hint }}</p>
            </div>
        </div>

        <div class="flex items-center gap-4">
            <Button type="submit" :disabled="form.processing">Save</Button>
            <span v-if="form.recentlySuccessful" class="text-sm text-muted-foreground">Saved.</span>
        </div>
    </form>
</template>
