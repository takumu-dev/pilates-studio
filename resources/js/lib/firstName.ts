/** For example "Sari" of "Sari Utami". */
export function firstName(name: string): string {
    return name.split(' ')[0] ?? name;
}
