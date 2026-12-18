<script setup lang="ts">
// The reminder as it appears on the patient's phone.
import { Loader2, User } from '@lucide/vue';
import { computed } from 'vue';
import type { ReminderPreview } from '@/composables/useReminderPreview';

const props = defineProps<{
    preview: ReminderPreview | null;
    loading?: boolean;
}>();

const isNumber = computed(() => /^\+?\d/.test(props.preview?.sender ?? ''));
const initials = computed(() => (props.preview?.sender ?? '?').slice(0, 2).toUpperCase());
</script>

<template>
    <div class="mx-auto w-full max-w-[18rem] rounded-[2rem] border-[6px] border-slate-800 bg-slate-50 p-3 shadow-lg dark:border-slate-600">
        <div class="mb-3 flex flex-col items-center gap-1 border-b border-slate-200 pb-3">
            <div class="flex size-10 items-center justify-center rounded-full bg-slate-300 text-sm font-semibold text-slate-700">
                <User v-if="isNumber" class="size-5" />
                <template v-else>{{ initials }}</template>
            </div>
            <div class="text-sm font-semibold text-slate-900">{{ preview?.sender ?? '…' }}</div>
            <div class="text-[0.7rem] text-slate-500">
                {{ preview?.sender_type === 'number' ? 'Text message' : 'Text message · can\'t reply' }}
            </div>
        </div>

        <div class="relative min-h-24">
            <div
                v-if="preview"
                class="max-w-[90%] rounded-2xl rounded-bl-sm bg-slate-200 px-3 py-2 text-[0.8rem] leading-snug whitespace-pre-line text-slate-900"
            >
                {{ preview.message }}
            </div>
            <Loader2 v-if="loading" class="absolute top-1 right-1 size-3.5 animate-spin text-slate-400" />
        </div>

        <div v-if="preview" class="mt-3 text-center text-[0.7rem] text-slate-500">
            {{ preview.characters }} characters ·
            <span :class="preview.sms > 1 ? 'font-semibold text-amber-600' : ''">
                {{ preview.sms }} SMS{{ preview.sms > 1 ? ' (costs ' + preview.sms + '×)' : '' }}
            </span>
        </div>
    </div>
</template>
