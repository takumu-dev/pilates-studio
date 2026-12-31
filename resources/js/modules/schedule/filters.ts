import type { Instructor, ScheduledSession } from '@/modules/schedule/types';

/** A session can have an instructor who does not work at this location now. */
export function instructorsOf(
    instructors: Instructor[],
    sessions: ScheduledSession[],
): Instructor[] {
    const names = new Map(instructors.map(({ id, name }) => [id, name]));

    for (const { session } of sessions) {
        names.set(session.instructorId, session.instructor);
    }

    return [...names]
        .map(([id, name]) => ({ id, name }))
        .sort((one, other) => one.name.localeCompare(other.name));
}
