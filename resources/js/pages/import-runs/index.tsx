import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import ImportStatusBadge from '@/components/import-status-badge';
import { Button } from '@/components/ui/button';
import { formatDateTime, formatDuration } from '@/lib/format';
import { index, show } from '@/routes/import-runs';
import type { ImportRun, Paginated } from '@/types';

type Props = {
    importRuns: Paginated<ImportRun>;
};

export default function ImportRunsIndex({ importRuns }: Props) {
    return (
        <>
            <Head title="Import runs" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Import runs"
                    description="Every import, newest first. Runs queued with Run now appear here once a queue worker picks them up."
                />

                {importRuns.data.length === 0 ? (
                    <div className="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground">
                        Nothing has been imported yet.
                    </div>
                ) : (
                    <div className="overflow-x-auto rounded-xl border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">#</th>
                                    <th className="px-4 py-3 font-medium">
                                        Spreadsheet
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Status
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Trigger
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Started
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Duration
                                    </th>
                                    <th className="px-4 py-3 text-right font-medium">
                                        Read
                                    </th>
                                    <th className="px-4 py-3 text-right font-medium">
                                        Written
                                    </th>
                                    <th className="px-4 py-3 text-right font-medium">
                                        Skipped
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {importRuns.data.map((run) => (
                                    <tr key={run.id}>
                                        <td className="px-4 py-3">
                                            <Link
                                                href={show(run)}
                                                className="font-medium hover:underline"
                                            >
                                                {run.id}
                                            </Link>
                                        </td>
                                        <td className="px-4 py-3">
                                            {run.spreadsheet?.name}
                                        </td>
                                        <td className="px-4 py-3">
                                            <Link href={show(run)}>
                                                <ImportStatusBadge
                                                    status={run.status}
                                                />
                                            </Link>
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {run.trigger}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {formatDateTime(run.started_at)}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {formatDuration(
                                                run.started_at,
                                                run.finished_at,
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-right tabular-nums">
                                            {run.rows_read}
                                        </td>
                                        <td className="px-4 py-3 text-right tabular-nums">
                                            {run.rows_written}
                                        </td>
                                        <td className="px-4 py-3 text-right tabular-nums">
                                            {run.rows_skipped}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {importRuns.last_page > 1 && (
                    <div className="flex items-center justify-between text-sm text-muted-foreground">
                        <span>
                            Page {importRuns.current_page} of{' '}
                            {importRuns.last_page}
                        </span>
                        <div className="flex gap-2">
                            <Button
                                asChild={importRuns.prev_page_url !== null}
                                variant="outline"
                                size="sm"
                                disabled={importRuns.prev_page_url === null}
                            >
                                {importRuns.prev_page_url ? (
                                    <Link href={importRuns.prev_page_url}>
                                        Previous
                                    </Link>
                                ) : (
                                    'Previous'
                                )}
                            </Button>
                            <Button
                                asChild={importRuns.next_page_url !== null}
                                variant="outline"
                                size="sm"
                                disabled={importRuns.next_page_url === null}
                            >
                                {importRuns.next_page_url ? (
                                    <Link href={importRuns.next_page_url}>
                                        Next
                                    </Link>
                                ) : (
                                    'Next'
                                )}
                            </Button>
                        </div>
                    </div>
                )}
            </div>
        </>
    );
}

ImportRunsIndex.layout = {
    breadcrumbs: [{ title: 'Import runs', href: index() }],
};
