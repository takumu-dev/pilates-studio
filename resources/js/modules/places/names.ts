import { t } from '@/lib/texts';
import type { SpotKind, TimeZone } from '@/modules/places/types';

/** The names that people in Indonesia use, from west to east. */
export const timeZoneNames: Record<TimeZone, () => string> = {
    'Asia/Jakarta': () => t('places.western'),
    'Asia/Makassar': () => t('places.central'),
    'Asia/Jayapura': () => t('places.eastern'),
};

export const spotKindNames: Record<SpotKind, () => string> = {
    reformer: () => t('places.reformer'),
    mat: () => t('places.mat'),
};

/** For example "8 reformer, 2 matras". */
export function spotCounts(reformers: number, mats: number): string {
    const counts = [
        reformers > 0 && t('places.reformer_count', { count: reformers }),
        mats > 0 && t('places.mat_count', { count: mats }),
    ].filter(Boolean);

    return counts.length === 0 ? t('places.no_spots') : counts.join(', ');
}
