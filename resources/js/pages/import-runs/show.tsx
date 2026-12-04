import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import ImportStatusBadge from '@/components/import-status-badge';
import { Badge } from '@/components/ui/badge';
import { formatDateTime, formatDuration } from '@/lib/format';
import { index, show } from '@/routes/import-runs';
import { show as showSpreadsheet } from '@/routes/spreadsheets';
import type { ImportRun } from '@/types';

type Props = {
    importRun: ImportRun;
};

export default function ShowImportRun({ importRun }: Props) {
    const messages = importRun.messages ?? [];
    const details: [string, React.ReactNode][] = [
        ['Status', <ImportStatusBadge status={importRun.status} />],
        [
            'Spreadsheet',
            importRun.spreadsheet ? (
                <Link
                    href={showSpreadsheet(importRun.spreadsheet)}
                    className="hover:underline"
                >
                    {importRun.spreadsheet.name}
                </Link>
            ) : null,
        ],
        ['Trigger', importRun.trigger],
        ['Started', formatDateTime(importRun.started_at)],
        [
            'Duration',
            formatDuration(importRun.started_at, importRun.finished_at),
        ],
        ['Rows read', importRun.rows_read],
        ['Rows written', importRun.rows_written],
        ['Rows skipped', importRun.rows_skipped],
    ];

    return (
        <>
            <Head title={`Import run #${importRun.id}`} />

            <div className="space-y-8 p-4">
                <Heading title={`Import run #${importRun.id}`} />

                <dl className="grid max-w-3xl grid-cols-2 gap-x-6 gap-y-4 text-sm sm:grid-cols-4">
                    {details.map(([label, value]) => (
                        <div key={label} className="space-y-1">
                            <dt className="text-muted-foreground">{label}</dt>
                            <dd className="font-medium tabular-nums">
                                {value}
                            </dd>
                        </div>
                    ))}
                </dl>

                <section className="space-y-3">
                    <Heading
                        variant="small"
                        title="Messages"
                        description="Errors stopped a tab or table from being imported. Warnings mark skipped rows and columns."
                    />

                    {messages.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No warnings or errors.
                        </p>
                    ) : (
                        <div className="overflow-x-auto rounded-xl border">
                            <table className="w-full text-sm">
                                <thead className="bg-muted/50 text-left text-muted-foreground">
                                    <tr>
                                        <th className="px-4 py-2 font-medium">
                                            Level
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Tab
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Table
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Row
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Message
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {messages.map((message, index) => (
                                        <tr key={index} className="align-top">
                                            <td className="px-4 py-2">
                                                <Badge
                                                    variant={
                                                        message.level ===
                                                        'error'
                                                            ? 'destructive'
                                                            : 'secondary'
                                                    }
                                                >
                                                    {message.level}
                                                </Badge>
                                            </td>
                                            <td className="px-4 py-2">
                                                {message.tab ?? '—'}
                                            </td>
                                            <td className="px-4 py-2 font-mono">
                                                {message.table ?? '—'}
                                            </td>
                                            <td className="px-4 py-2 tabular-nums">
                                                {message.row ?? '—'}
                                            </td>
                                            <td className="px-4 py-2">
                                                {message.message}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

ShowImportRun.layout = ({ importRun }: Props) => ({
    breadcrumbs: [
        { title: 'Import runs', href: index() },
        { title: `#${importRun.id}`, href: show(importRun) },
    ],
});
