import { usePage } from '@inertiajs/vue3';

/**
 * Gives a text of lang/<language>/ in the language of the user. Write the key as a fixed text, because
 * a test reads it here and checks that both languages have it.
 */
export function t(
    key: string,
    values: Record<string, string | number> = {},
): string {
    const text = usePage().props.texts[key] ?? key;

    return text.replace(/:(\w+)/g, (name, value: string) =>
        String(values[value] ?? name),
    );
}
