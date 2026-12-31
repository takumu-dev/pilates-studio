import type { Directive } from 'vue';
import type { Overlap } from '@/modules/schedule/types';
import type { Auth } from '@/types/auth';
import type { FlashToast } from '@/types/ui';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            version: string | null;
            locale: string;
            texts: Record<string, string>;
            auth: Auth;
            [key: string]: unknown;
        };
        flashDataType: {
            toast?: FlashToast;
            /** The reason why a class or a change is not saved. */
            overlaps?: Overlap[];
            /** The label of a spot that a different member booked first. */
            takenSpot?: string;
        };
    }
}

declare module 'vue' {
    interface GlobalDirectives {
        vFocus: Directive<HTMLElement, boolean | undefined>;
    }
}
