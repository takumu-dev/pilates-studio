import { router } from '@inertiajs/vue3';
import { onUnmounted, ref, watchEffect } from 'vue';

/**
 * For a page that sends requests in the background. After a new release, or in a new language, the
 * answer to such a request cannot change the page, and the page would show old data without a
 * message. This loads the page again.
 *
 * @param isReady false while the page has something that a reload would lose
 */
export function useNewVersion(isReady: () => boolean) {
    const isOld = ref(false);

    onUnmounted(
        router.on('location', ({ detail: { url, versionChange } }) => {
            // The router itself opens a different page.
            if (versionChange && url.pathname === window.location.pathname) {
                isOld.value = true;
            }
        }),
    );

    watchEffect(() => {
        if (isOld.value && isReady()) {
            window.location.reload();
        }
    });
}
