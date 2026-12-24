<script setup lang="ts">
// Upload / replace / remove the panoramic X-ray (OPG) of the plan.
import { ImagePlus, Loader2, Trash2, Upload } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { firstError, sendForm, sendJson } from '@/lib/http';
import { destroy, store } from '@/routes/plans/xray';

const props = defineProps<{ planId: number }>();

const url = defineModel<string | null>('url', { required: true });
const takenAt = defineModel<string>('takenAt', { required: true });

const uploading = ref(false);
const dragging = ref(false);
const input = ref<HTMLInputElement | null>(null);

async function upload(file: File | undefined): Promise<void> {
    if (!file) return;

    uploading.value = true;

    try {
        const form = new FormData();
        form.append('xray', file);
        const result = await sendForm<{ url: string; xray_taken_at: string | null }>(store(props.planId).url, form);
        url.value = result.url;

        if (!takenAt.value && result.xray_taken_at) {
            takenAt.value = result.xray_taken_at;
        }
    } catch (error) {
        toast.error(firstError(error));
    } finally {
        uploading.value = false;

        if (input.value) input.value.value = '';
    }
}

async function remove(): Promise<void> {
    if (!confirm('Remove the X-ray from this plan?')) return;

    try {
        await sendJson('DELETE', destroy(props.planId).url);
        url.value = null;
    } catch (error) {
        toast.error(firstError(error));
    }
}

function onDrop(event: DragEvent): void {
    dragging.value = false;
    void upload(event.dataTransfer?.files?.[0]);
}
</script>

<template>
    <div class="space-y-3">
        <div
            class="relative overflow-hidden rounded-lg border border-dashed transition"
            :class="dragging ? 'border-primary bg-primary/5' : 'border-border'"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="onDrop"
        >
            <Dialog v-if="url">
                <DialogTrigger as-child>
                    <button type="button" title="Open full size" class="block w-full cursor-zoom-in">
                        <img :src="url" alt="Panoramic X-ray" class="block w-full bg-black object-contain" />
                    </button>
                </DialogTrigger>
                <!-- As large as the window allows, but not larger than the picture itself. -->
                <DialogContent class="w-max sm:max-w-[calc(100%-2rem)]" :aria-describedby="undefined">
                    <DialogHeader>
                        <DialogTitle>Panoramic X-ray</DialogTitle>
                    </DialogHeader>
                    <img :src="url" alt="Panoramic X-ray" class="max-h-[calc(100svh-8rem)] rounded bg-black" />
                </DialogContent>
            </Dialog>
            <button
                v-else
                type="button"
                class="flex w-full flex-col items-center gap-2 px-4 py-8 text-center text-sm text-muted-foreground hover:bg-muted/40"
                @click="input?.click()"
            >
                <ImagePlus class="size-7" />
                <span><span class="font-medium text-foreground">Upload the panoramic X-ray</span> or drop it here</span>
                <span class="text-xs">JPG, PNG, WebP or TIFF</span>
            </button>
            <div v-if="uploading" class="absolute inset-0 flex items-center justify-center bg-background/70">
                <Loader2 class="size-6 animate-spin" />
            </div>
        </div>

        <input
            ref="input"
            type="file"
            accept="image/jpeg,image/png,image/webp,image/tiff,image/bmp,.tif,.tiff"
            class="hidden"
            @change="upload(($event.target as HTMLInputElement).files?.[0])"
        />

        <div class="flex items-end gap-2">
            <div class="grid flex-1 gap-1.5">
                <Label for="xray_taken_at" class="text-xs text-muted-foreground">Date of the X-ray</Label>
                <Input id="xray_taken_at" v-model="takenAt" type="date" class="h-8" />
            </div>
            <Button v-if="url" type="button" size="sm" variant="outline" @click="input?.click()">
                <Upload class="size-4" />Replace
            </Button>
            <Button v-if="url" type="button" size="sm" variant="ghost" class="text-destructive" @click="remove">
                <Trash2 class="size-4" />
            </Button>
        </div>
    </div>
</template>
