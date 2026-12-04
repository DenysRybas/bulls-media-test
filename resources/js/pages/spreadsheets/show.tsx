import { Head, Link } from '@inertiajs/react';
import { ExternalLink, Pencil, Plus } from 'lucide-react';
import { destroy as destroySheetTab } from '@/actions/App/Http/Controllers/SheetTabController';
import { destroy as destroySpreadsheet } from '@/actions/App/Http/Controllers/SpreadsheetController';
import { store as runImport } from '@/actions/App/Http/Controllers/SpreadsheetImportController';
import {
    create as createTableMapping,
    destroy as destroyTableMapping,
    edit as editTableMapping,
} from '@/actions/App/Http/Controllers/TableMappingController';
import ConfirmDeleteButton from '@/components/confirm-delete-button';
import Heading from '@/components/heading';
import ImportStatusBadge from '@/components/import-status-badge';
import RunImportButton from '@/components/run-import-button';
import SheetTabDialog from '@/components/sheet-tab-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDateTime, formatDuration } from '@/lib/format';
import { index as runsIndex, show as showRun } from '@/routes/import-runs';
import { edit, index, show } from '@/routes/spreadsheets';
import type { ImportRun, SheetTab, Spreadsheet, TableMapping } from '@/types';

type Props = {
    spreadsheet: Spreadsheet;
    recentRuns: ImportRun[];
};

export default function ShowSpreadsheet({ spreadsheet, recentRuns }: Props) {
    const sheetTabs = spreadsheet.sheet_tabs ?? [];

    return (
        <>
            <Head title={spreadsheet.name} />

            <div className="space-y-8 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="space-y-1">
                        <div className="flex items-center gap-3">
                            <h1 className="text-xl font-semibold tracking-tight">
                                {spreadsheet.name}
                            </h1>
                            {!spreadsheet.is_active && (
                                <Badge variant="outline">Inactive</Badge>
                            )}
                        </div>
                        <a
                            href={`https://docs.google.com/spreadsheets/d/${spreadsheet.google_spreadsheet_id}`}
                            target="_blank"
                            rel="noreferrer"
                            className="inline-flex items-center gap-1 font-mono text-xs text-muted-foreground hover:underline"
                        >
                            {spreadsheet.google_spreadsheet_id}
                            <ExternalLink className="size-3" />
                        </a>
                        <p className="text-sm text-muted-foreground">
                            Last successful import:{' '}
                            {formatDateTime(spreadsheet.last_imported_at)}
                        </p>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <RunImportButton
                            form={runImport.form(spreadsheet)}
                            title={`Import “${spreadsheet.name}” now?`}
                        />
                        <Button asChild variant="outline" size="sm">
                            <Link href={edit(spreadsheet)}>
                                <Pencil />
                                Edit
                            </Link>
                        </Button>
                        <ConfirmDeleteButton
                            form={destroySpreadsheet.form(spreadsheet)}
                            iconOnly
                            title={`Delete ${spreadsheet.name}?`}
                            description="Its tabs, mappings and run log are deleted. Tables and rows already imported are kept."
                        />
                    </div>
                </div>

                <section className="space-y-4">
                    <div className="flex items-center justify-between gap-4">
                        <Heading
                            variant="small"
                            title="Tabs"
                            description="Each tab feeds one or more tables. Columns are matched by header name."
                        />
                        <SheetTabDialog
                            spreadsheet={spreadsheet}
                            trigger={
                                <Button size="sm">
                                    <Plus />
                                    Add tab
                                </Button>
                            }
                        />
                    </div>

                    {sheetTabs.length === 0 ? (
                        <div className="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground">
                            No tabs yet. Add the tabs you want to import.
                        </div>
                    ) : (
                        sheetTabs.map((sheetTab) => (
                            <SheetTabCard
                                key={sheetTab.id}
                                spreadsheet={spreadsheet}
                                sheetTab={sheetTab}
                            />
                        ))
                    )}
                </section>

                <section className="space-y-4">
                    <div className="flex items-center justify-between gap-4">
                        <Heading variant="small" title="Recent runs" />
                        <Link
                            href={runsIndex()}
                            className="text-sm text-muted-foreground hover:underline"
                        >
                            All runs
                        </Link>
                    </div>

                    {recentRuns.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            This spreadsheet has not been imported yet.
                        </p>
                    ) : (
                        <ul className="divide-y rounded-xl border text-sm">
                            {recentRuns.map((run) => (
                                <li key={run.id}>
                                    <Link
                                        href={showRun(run)}
                                        className="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-3 hover:bg-muted/50"
                                    >
                                        <ImportStatusBadge
                                            status={run.status}
                                        />
                                        <span>
                                            {formatDateTime(run.started_at)}
                                        </span>
                                        <span className="text-muted-foreground">
                                            {run.trigger} ·{' '}
                                            {formatDuration(
                                                run.started_at,
                                                run.finished_at,
                                            )}
                                        </span>
                                        <span className="ml-auto text-muted-foreground">
                                            {run.rows_read} read ·{' '}
                                            {run.rows_written} written ·{' '}
                                            {run.rows_skipped} skipped
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </>
    );
}

function SheetTabCard({
    spreadsheet,
    sheetTab,
}: {
    spreadsheet: Spreadsheet;
    sheetTab: SheetTab;
}) {
    const tableMappings = sheetTab.table_mappings ?? [];

    return (
        <div className="rounded-xl border">
            <div className="flex flex-wrap items-center justify-between gap-2 border-b px-4 py-3">
                <div className="flex items-center gap-3">
                    <span className="font-medium">{sheetTab.tab_name}</span>
                    <span className="text-xs text-muted-foreground">
                        Header row {sheetTab.header_row}
                    </span>
                    {!sheetTab.is_active && (
                        <Badge variant="outline">Inactive</Badge>
                    )}
                </div>
                <div className="flex items-center gap-1">
                    <Button asChild variant="outline" size="sm">
                        <Link href={createTableMapping(sheetTab)}>
                            <Plus />
                            Add table mapping
                        </Link>
                    </Button>
                    <SheetTabDialog
                        spreadsheet={spreadsheet}
                        sheetTab={sheetTab}
                        trigger={
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label="Edit tab"
                            >
                                <Pencil />
                            </Button>
                        }
                    />
                    <ConfirmDeleteButton
                        form={destroySheetTab.form(sheetTab)}
                        iconOnly
                        label="Delete tab"
                        title={`Delete the tab ${sheetTab.tab_name}?`}
                        description="Its table mappings are deleted too. Tables and rows already imported are kept."
                    />
                </div>
            </div>

            {tableMappings.length === 0 ? (
                <p className="px-4 py-6 text-sm text-muted-foreground">
                    No table mappings yet. Nothing is imported from this tab.
                </p>
            ) : (
                <ul className="divide-y">
                    {tableMappings.map((tableMapping) => (
                        <TableMappingRow
                            key={tableMapping.id}
                            tableMapping={tableMapping}
                        />
                    ))}
                </ul>
            )}
        </div>
    );
}

function TableMappingRow({ tableMapping }: { tableMapping: TableMapping }) {
    const keyColumns = tableMapping.key_columns ?? [];

    return (
        <li className="space-y-2 px-4 py-3">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="flex flex-wrap items-center gap-2">
                    <span className="text-sm text-muted-foreground">→</span>
                    <code className="font-semibold">
                        {tableMapping.target_table}
                    </code>
                    <Badge variant="secondary">{tableMapping.mode}</Badge>
                    {keyColumns.length > 0 && (
                        <span className="text-xs text-muted-foreground">
                            key: {keyColumns.join(', ')}
                        </span>
                    )}
                    {!tableMapping.is_active && (
                        <Badge variant="outline">Inactive</Badge>
                    )}
                </div>
                <div className="flex items-center gap-1">
                    <Button
                        asChild
                        variant="ghost"
                        size="icon"
                        aria-label="Edit table mapping"
                    >
                        <Link href={editTableMapping(tableMapping)}>
                            <Pencil />
                        </Link>
                    </Button>
                    <ConfirmDeleteButton
                        form={destroyTableMapping.form(tableMapping)}
                        iconOnly
                        label="Delete table mapping"
                        title={`Delete the mapping to ${tableMapping.target_table}?`}
                        description="The table and its rows are kept; this tab just stops feeding it."
                    />
                </div>
            </div>

            <div className="flex flex-wrap gap-1.5">
                {(tableMapping.column_mappings ?? []).map((columnMapping) => (
                    <span
                        key={columnMapping.id}
                        className="rounded-md bg-muted px-2 py-0.5 text-xs"
                    >
                        {columnMapping.source_column} →{' '}
                        <code>{columnMapping.target_column}</code>{' '}
                        <span className="text-muted-foreground">
                            {columnMapping.data_type}
                        </span>
                    </span>
                ))}
            </div>
        </li>
    );
}

ShowSpreadsheet.layout = ({ spreadsheet }: Props) => ({
    breadcrumbs: [
        { title: 'Spreadsheets', href: index() },
        { title: spreadsheet.name, href: show(spreadsheet) },
    ],
});
