/**
 * A timestamp in the browser's locale, or a dash when there is none.
 */
export function formatDateTime(value: string | null | undefined): string {
    if (!value) {
        return '—';
    }

    return new Date(value).toLocaleString(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

/**
 * How long a run took, e.g. "4s" or "2m 5s".
 */
export function formatDuration(
    startedAt: string | null,
    finishedAt: string | null,
): string {
    if (!startedAt || !finishedAt) {
        return '—';
    }

    const seconds = Math.max(
        0,
        Math.round(
            (new Date(finishedAt).getTime() - new Date(startedAt).getTime()) /
                1000,
        ),
    );

    return seconds < 60
        ? `${seconds}s`
        : `${Math.floor(seconds / 60)}m ${seconds % 60}s`;
}
