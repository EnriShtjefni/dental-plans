import { onBeforeUnmount, onMounted, watch } from 'vue';
import { updateTheme } from '@/composables/useAppearance';
import type { Appearance } from '@/types';

/**
 * For pages the patient reads on the clinic's tablet: always light and in the
 * patient's language. The clinic's own settings come back on leaving the page.
 */
export function usePatientScreen(language: () => string): void {
    let clinicLanguage = 'en';

    onMounted(() => {
        const root = document.documentElement;
        clinicLanguage = root.lang;
        root.lang = language();
        root.classList.remove('dark');
    });

    watch(language, (value) => (document.documentElement.lang = value));

    onBeforeUnmount(() => {
        document.documentElement.lang = clinicLanguage;
        updateTheme(
            (localStorage.getItem('appearance') ?? 'system') as Appearance,
        );
    });
}
