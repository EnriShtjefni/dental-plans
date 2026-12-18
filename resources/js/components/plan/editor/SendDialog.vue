<script setup lang="ts">
// Send the plan link to the patient (WhatsApp, email or copy).
import { Check, Copy, ExternalLink, FileDown, Mail, MessageCircle } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { trans } from '@/lib/format';
import { sendJson } from '@/lib/http';
import { sent } from '@/routes/plans';
import type { PlanPatient, Translations } from '@/types/plan';

const props = defineProps<{
    planId: number;
    shareUrl: string;
    pdfUrl: string;
    patient: PlanPatient;
    clinicName: string;
    t: Translations;
}>();

const emit = defineEmits<{ sent: [] }>();
const open = defineModel<boolean>('open', { default: false });
const copied = ref(false);

const message = computed(() =>
    [
        trans(props.t.dear, { name: props.patient.name }),
        '',
        `${props.t.your_treatment_plan}: ${props.shareUrl}`,
        '',
        props.clinicName,
    ].join('\n'),
);

const phoneDigits = computed(() => {
    const digits = (props.patient.phone ?? '').replace(/\D/g, '');

    return digits.startsWith('00') ? digits.slice(2) : digits;
});

const whatsappUrl = computed(() => {
    const text = encodeURIComponent(message.value);

    return phoneDigits.value ? `https://wa.me/${phoneDigits.value}?text=${text}` : `https://wa.me/?text=${text}`;
});

const mailUrl = computed(() => {
    const subject = encodeURIComponent(`${props.t.your_treatment_plan} – ${props.clinicName}`);

    return `mailto:${props.patient.email ?? ''}?subject=${subject}&body=${encodeURIComponent(message.value)}`;
});

async function markSent(): Promise<void> {
    try {
        await sendJson('POST', sent(props.planId).url);
        emit('sent');
    } catch {
        // Not important enough to bother the user.
    }
}

async function copyLink(): Promise<void> {
    await navigator.clipboard.writeText(props.shareUrl);
    copied.value = true;
    setTimeout(() => (copied.value = false), 2000);
    void markSent();
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Send the plan to {{ patient.full_name }}</DialogTitle>
                <DialogDescription>
                    The patient opens a private page with the plan, the animation and a PDF download.
                    You will see here when they open it.
                </DialogDescription>
            </DialogHeader>

            <div class="flex gap-2">
                <Input :model-value="shareUrl" readonly class="font-mono text-xs" @focus="($event.target as HTMLInputElement).select()" />
                <Button type="button" variant="outline" @click="copyLink">
                    <Check v-if="copied" class="size-4 text-emerald-600" />
                    <Copy v-else class="size-4" />
                    {{ copied ? 'Copied' : 'Copy' }}
                </Button>
            </div>

            <div class="grid gap-2 sm:grid-cols-2">
                <Button as-child class="bg-[#25D366] text-white hover:bg-[#1ebe5b]">
                    <a :href="whatsappUrl" target="_blank" rel="noopener" @click="markSent">
                        <MessageCircle class="size-4" />
                        WhatsApp{{ patient.phone ? '' : ' (choose contact)' }}
                    </a>
                </Button>
                <Button as-child variant="outline">
                    <a :href="mailUrl" @click="markSent">
                        <Mail class="size-4" />
                        Email{{ patient.email ? '' : ' (no address saved)' }}
                    </a>
                </Button>
                <Button as-child variant="outline">
                    <a :href="shareUrl" target="_blank" rel="noopener">
                        <ExternalLink class="size-4" />
                        Open patient page
                    </a>
                </Button>
                <Button as-child variant="outline">
                    <a :href="pdfUrl" target="_blank" rel="noopener">
                        <FileDown class="size-4" />
                        Download PDF
                    </a>
                </Button>
            </div>

            <details class="text-sm text-muted-foreground">
                <summary class="cursor-pointer">Message text</summary>
                <pre class="mt-2 rounded-md bg-muted p-3 font-sans text-xs whitespace-pre-wrap">{{ message }}</pre>
            </details>
        </DialogContent>
    </Dialog>
</template>
