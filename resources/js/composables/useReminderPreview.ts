// Fetches the exact reminder text from the server (same code as the real
// sending), a moment after the inputs stop changing.
import { useDebounceFn } from '@vueuse/core';
import { ref, watch } from 'vue';
import type { WatchSource } from 'vue';
import { sendJson } from '@/lib/http';
import { preview } from '@/routes/reminders';

export interface ReminderPreviewInput {
    language: string;
    name?: string | null;
    date?: string | null;
    time?: string | null;
    template?: string | null;
    sender_name?: string | null;
    sender_number?: string | null;
    clinic_name?: string | null;
    phone?: string | null;
}

export interface ReminderPreview {
    sender: string;
    sender_type: 'name' | 'number' | 'test';
    message: string;
    characters: number;
    sms: number;
    unicode: boolean;
    send_times: string[];
}

export function useReminderPreview(input: WatchSource<ReminderPreviewInput | null>) {
    const result = ref<ReminderPreview | null>(null);
    const loading = ref(false);
    let request = 0;

    const load = useDebounceFn(async (value: ReminderPreviewInput | null) => {
        if (!value) return;

        const id = ++request;
        loading.value = true;

        try {
            const data = await sendJson<ReminderPreview>('POST', preview().url, value);

            // Ignore answers that arrive after a newer request.
            if (id === request) result.value = data;
        } catch {
            // Keep the last preview; the form shows its own validation errors.
        } finally {
            if (id === request) loading.value = false;
        }
    }, 300);

    watch(input, (value) => void load(value), { immediate: true, deep: true });

    return { preview: result, loading };
}
