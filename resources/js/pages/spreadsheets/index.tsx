import { Head, Link } from '@inertiajs/react';
import { Plus, Settings2 } from 'lucide-react';
import {
    store as runImport,
    storeAll as runAllImports,
} from '@/actions/App/Http/Controllers/SpreadsheetImportController';
import Heading from '@/components/heading';
import ImportStatusBadge from '@/components/import-status-badge';
import RunImportButton from '@/components/run-import-button';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/format';
import { show as showRun } from '@/routes/import-runs';
import { create, index, show } from '@/routes/spreadsheets';
import type { Spreadsheet } from '@/types';

type Props = {
    spreadsheets: Spreadsheet[];
};

export default function SpreadsheetsIndex({ spreadsheets }: Props) {
    return (
        <>
            <Head title="Spreadsheets" />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Spreadsheets"
                        description="Google Sheets imported into the database every day at 02:00."
                    />

                    <div className="flex gap-2">
                        {spreadsheets.length > 0 && (
                            <RunImportButton
                                form={runAllImports.form()}
                                title="Run all active spreadsheets now?"
                                label="Run all now"
                            />
                        )}
                        <Button asChild size="sm">
                            <Link href={create()}>
                                <Plus />
                                Add spreadsheet
                            </Link>
                        </Button>
                    </div>
                </div>

                {spreadsheets.length === 0 ? (
                    <div className="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground">
                        No spreadsheets yet. Add one to start importing.
                    </div>
                ) : (
                    <div className="overflow-x-auto rounded-xl border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        Name
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Tabs
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Status
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Last run
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Last successful import
                                    </th>
                                    <th className="px-4 py-3" />
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {spreadsheets.map((spreadsheet) => (
                                    <tr key={spreadsheet.id}>
                                        <td className="px-4 py-3">
                                            <Link
                                                href={show(spreadsheet)}
                                                className="font-medium underline-offset-4 hover:underline"
                                            >
                                                {spreadsheet.name}
                                            </Link>
                                            <div className="max-w-64 truncate font-mono text-xs text-muted-foreground">
                                                {
                                                    spreadsheet.google_spreadsheet_id
                                                }
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            {spreadsheet.sheet_tabs_count}
                                        </td>
                                        <td className="px-4 py-3">
                                            {spreadsheet.is_active ? (
                                                <Badge variant="secondary">
                                                    Active
                                                </Badge>
                                            ) : (
                                                <Badge variant="outline">
                                                    Inactive
                                                </Badge>
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            {spreadsheet.latest_import_run ? (
                                                <Link
                                                    href={showRun(
                                                        spreadsheet.latest_import_run,
                                                    )}
                                                    className="flex items-center gap-2 hover:underline"
                                                >
                                                    <ImportStatusBadge
                                                        status={
                                                            spreadsheet
                                                                .latest_import_run
                                                                .status
                                                        }
                                                    />
                                                    <span className="text-muted-foreground">
                                                        {formatDateTime(
                                                            spreadsheet
                                                                .latest_import_run
                                                                .started_at,
                                                        )}
                                                    </span>
                                                </Link>
                                            ) : (
                                                <span className="text-muted-foreground">
                                                    Never
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {formatDateTime(
                                                spreadsheet.last_imported_at,
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex justify-end gap-2">
                                                <RunImportButton
                                                    form={runImport.form(
                                                        spreadsheet,
                                                    )}
                                                    title={`Import “${spreadsheet.name}” now?`}
                                                />
                                                <Button
                                                    asChild
                                                    variant="outline"
                                                    size="sm"
                                                >
                                                    <Link
                                                        href={show(spreadsheet)}
                                                    >
                                                        <Settings2 />
                                                        Configure
                                                    </Link>
                                                </Button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </>
    );
}

SpreadsheetsIndex.layout = {
    breadcrumbs: [{ title: 'Spreadsheets', href: index() }],
};
