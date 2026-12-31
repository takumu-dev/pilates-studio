import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { t } from '@/lib/texts';

export function initializeFlashToast(): void {
    router.on('flash', (event) => {
        const data = event.detail.flash.toast;

        if (!data) {
            return;
        }

        toast[data.type](data.message);
    });
    // Without a connection, nothing else on the page says that the last step did not happen.
    router.on('networkError', () => {
        toast.error(t('layout.offline'));
    });
}
