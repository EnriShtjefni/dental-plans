import { onBeforeUnmount, onMounted } from 'vue';

/** What the open page does on "back", if it has something to protect. */
let onBack: ((event: PopStateEvent) => void) | null = null;

/**
 * Must run before Inertia starts: listeners are called in the order they were
 * added, and only the first can stop Inertia from replacing the page.
 */
export function initializeLeaveWarning(): void {
    if (typeof window !== 'undefined') {
        window.addEventListener('popstate', (event) => onBack?.(event));
    }
}

/**
 * Asks before leaving throws away what was typed: on reload, on closing the tab
 * and on "back", which on a tablet is an easy swipe to make by mistake.
 */
export function useLeaveWarning(
    unsaved: () => boolean,
    question: () => string,
): void {
    let step: 'here' | 'returning' | 'leaving' = 'here';

    function askOnUnload(event: BeforeUnloadEvent): void {
        if (unsaved()) {
            event.preventDefault();
        }
    }

    function askOnBack(event: PopStateEvent): void {
        if (step === 'leaving' || (step === 'here' && !unsaved())) {
            return;
        }

        event.stopImmediatePropagation();

        if (step === 'here') {
            // Return first, then ask: browsers close a question that is asked while they move.
            step = 'returning';
            history.forward();

            return;
        }

        step = 'here';
        setTimeout(() => {
            if (confirm(question())) {
                step = 'leaving';
                history.back();
            }
        });
    }

    onMounted(() => {
        window.addEventListener('beforeunload', askOnUnload);
        onBack = askOnBack;
    });

    onBeforeUnmount(() => {
        window.removeEventListener('beforeunload', askOnUnload);
        onBack = null;
    });
}
