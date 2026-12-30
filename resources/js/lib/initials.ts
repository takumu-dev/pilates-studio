function getInitial(name: string): string {
    return Array.from(name)[0] ?? '';
}

/** The first letters of the first and the last name, for example "LH" for "Larasati Hadi". */
export function getInitials(fullName: string): string {
    const names = fullName.trim().split(/\s+/u);
    const last = names.length > 1 ? (names.at(-1) ?? '') : '';

    return `${getInitial(names[0] ?? '')}${getInitial(last)}`.toUpperCase();
}
