import { Head, Link, useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import {
    create,
    edit,
    store,
    update,
} from '@/actions/App/Http/Controllers/TableMappingController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { index, show } from '@/routes/spreadsheets';
import type { DataType, SheetTab, TableMapping, WriteMode } from '@/types';

type Props = {
    sheetTab: SheetTab & { spreadsheet: NonNullable<SheetTab['spreadsheet']> };
    tableMapping: TableMapping | null;
    dataTypes: DataType[];
};

type ColumnRow = {
    source_column: string;
    target_column: string;
    data_type: DataType;
    is_key: boolean;
};

type FormData = {
    target_table: string;
    mode: WriteMode;
    is_active: boolean;
    columns: ColumnRow[];
};

const emptyColumn: ColumnRow = {
    source_column: '',
    target_column: '',
    data_type: 'string',
    is_key: false,
};

/**
 * "Order ID" → "order_id": a suggestion for the target column, editable afterwards.
 */
function toColumnName(header: string): string {
    return header
        .trim()
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '_')
        .replace(/^_+|_+$/g, '')
        .replace(/^(\d)/, '_$1')
        .slice(0, 64);
}

export default function TableMappingForm({
    sheetTab,
    tableMapping,
    dataTypes,
}: Props) {
    const form = useForm<FormData>({
        target_table: tableMapping?.target_table ?? '',
        mode: tableMapping?.mode ?? 'upsert',
        is_active: tableMapping?.is_active ?? true,
        columns: tableMapping?.column_mappings?.map((columnMapping) => ({
            source_column: columnMapping.source_column,
            target_column: columnMapping.target_column,
            data_type: columnMapping.data_type,
            is_key: (tableMapping.key_columns ?? []).includes(
                columnMapping.target_column,
            ),
        })) ?? [{ ...emptyColumn }],
    });
    const errors = form.errors as Record<string, string | undefined>;
    const isUpsert = form.data.mode === 'upsert';

    function updateColumn(index: number, changes: Partial<ColumnRow>): void {
        form.setData(
            'columns',
            form.data.columns.map((column, columnIndex) =>
                columnIndex === index ? { ...column, ...changes } : column,
            ),
        );
    }

    function submit(event: FormEvent): void {
        event.preventDefault();
        form.submit(tableMapping ? update(tableMapping) : store(sheetTab), {
            preserveScroll: true,
        });
    }

    return (
        <>
            <Head
                title={
                    tableMapping ? 'Edit table mapping' : 'Add table mapping'
                }
            />

            <div className="p-4">
                <Heading
                    title={
                        tableMapping
                            ? 'Edit table mapping'
                            : 'Add table mapping'
                    }
                    description={`Rows of the tab "${sheetTab.tab_name}" are written to this table. Missing tables and columns are created on import.`}
                />

                <form onSubmit={submit} className="space-y-8">
                    <div className="grid max-w-3xl gap-6 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="target_table">Target table</Label>
                            <Input
                                id="target_table"
                                value={form.data.target_table}
                                onChange={(event) =>
                                    form.setData(
                                        'target_table',
                                        event.target.value,
                                    )
                                }
                                required
                                className="font-mono"
                                placeholder="sales"
                            />
                            <InputError message={errors.target_table} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="mode">Write mode</Label>
                            <Select
                                value={form.data.mode}
                                onValueChange={(value) =>
                                    form.setData('mode', value as WriteMode)
                                }
                            >
                                <SelectTrigger id="mode">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="upsert">
                                        Upsert: update rows with the same key
                                    </SelectItem>
                                    <SelectItem value="append">
                                        Append: always insert
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError message={errors.mode} />
                        </div>

                        <div className="flex items-center gap-3">
                            <Checkbox
                                id="is_active"
                                checked={form.data.is_active}
                                onCheckedChange={(checked) =>
                                    form.setData('is_active', checked === true)
                                }
                            />
                            <Label htmlFor="is_active">Active</Label>
                        </div>
                    </div>

                    <section className="space-y-3">
                        <Heading
                            variant="small"
                            title="Columns"
                            description={
                                isUpsert
                                    ? 'Headers are matched ignoring case and extra spaces. Tick the columns that identify a row.'
                                    : 'Headers are matched ignoring case and extra spaces.'
                            }
                        />

                        <div className="overflow-x-auto rounded-xl border">
                            <table className="w-full text-sm">
                                <thead className="bg-muted/50 text-left text-muted-foreground">
                                    <tr>
                                        <th className="px-3 py-2 font-medium">
                                            Sheet header
                                        </th>
                                        <th className="px-3 py-2 font-medium">
                                            Target column
                                        </th>
                                        <th className="px-3 py-2 font-medium">
                                            Type
                                        </th>
                                        {isUpsert && (
                                            <th className="px-3 py-2 font-medium">
                                                Key
                                            </th>
                                        )}
                                        <th className="px-3 py-2" />
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {form.data.columns.map((column, index) => (
                                        <tr key={index} className="align-top">
                                            <td className="px-3 py-2">
                                                <Input
                                                    aria-label="Sheet header"
                                                    value={column.source_column}
                                                    onChange={(event) =>
                                                        updateColumn(index, {
                                                            source_column:
                                                                event.target
                                                                    .value,
                                                        })
                                                    }
                                                    onBlur={() => {
                                                        if (
                                                            column.target_column ===
                                                            ''
                                                        ) {
                                                            updateColumn(
                                                                index,
                                                                {
                                                                    target_column:
                                                                        toColumnName(
                                                                            column.source_column,
                                                                        ),
                                                                },
                                                            );
                                                        }
                                                    }}
                                                    placeholder="Order ID"
                                                />
                                                <InputError
                                                    className="mt-1"
                                                    message={
                                                        errors[
                                                            `columns.${index}.source_column`
                                                        ]
                                                    }
                                                />
                                            </td>
                                            <td className="px-3 py-2">
                                                <Input
                                                    aria-label="Target column"
                                                    value={column.target_column}
                                                    onChange={(event) =>
                                                        updateColumn(index, {
                                                            target_column:
                                                                event.target
                                                                    .value,
                                                        })
                                                    }
                                                    className="font-mono"
                                                    placeholder="order_id"
                                                />
                                                <InputError
                                                    className="mt-1"
                                                    message={
                                                        errors[
                                                            `columns.${index}.target_column`
                                                        ]
                                                    }
                                                />
                                            </td>
                                            <td className="px-3 py-2">
                                                <Select
                                                    value={column.data_type}
                                                    onValueChange={(value) =>
                                                        updateColumn(index, {
                                                            data_type:
                                                                value as DataType,
                                                        })
                                                    }
                                                >
                                                    <SelectTrigger
                                                        aria-label="Type"
                                                        className="w-32"
                                                    >
                                                        <SelectValue />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        {dataTypes.map(
                                                            (dataType) => (
                                                                <SelectItem
                                                                    key={
                                                                        dataType
                                                                    }
                                                                    value={
                                                                        dataType
                                                                    }
                                                                >
                                                                    {dataType}
                                                                </SelectItem>
                                                            ),
                                                        )}
                                                    </SelectContent>
                                                </Select>
                                            </td>
                                            {isUpsert && (
                                                <td className="px-3 py-2">
                                                    <Checkbox
                                                        aria-label="Key column"
                                                        className="mt-2.5"
                                                        checked={column.is_key}
                                                        onCheckedChange={(
                                                            checked,
                                                        ) =>
                                                            updateColumn(
                                                                index,
                                                                {
                                                                    is_key:
                                                                        checked ===
                                                                        true,
                                                                },
                                                            )
                                                        }
                                                    />
                                                    <InputError
                                                        className="mt-1"
                                                        message={
                                                            errors[
                                                                `columns.${index}.is_key`
                                                            ]
                                                        }
                                                    />
                                                </td>
                                            )}
                                            <td className="px-3 py-2 text-right">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label="Remove column"
                                                    disabled={
                                                        form.data.columns
                                                            .length === 1
                                                    }
                                                    onClick={() =>
                                                        form.setData(
                                                            'columns',
                                                            form.data.columns.filter(
                                                                (
                                                                    _column,
                                                                    columnIndex,
                                                                ) =>
                                                                    columnIndex !==
                                                                    index,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    <Trash2 />
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <InputError message={errors.columns} />

                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                form.setData('columns', [
                                    ...form.data.columns,
                                    { ...emptyColumn },
                                ])
                            }
                        >
                            <Plus />
                            Add column
                        </Button>
                    </section>

                    <div className="flex items-center gap-4">
                        <Button type="submit" disabled={form.processing}>
                            {tableMapping ? 'Save' : 'Add table mapping'}
                        </Button>
                        <Link
                            href={show(sheetTab.spreadsheet_id)}
                            className="text-sm text-muted-foreground hover:underline"
                        >
                            Cancel
                        </Link>
                    </div>
                </form>
            </div>
        </>
    );
}

TableMappingForm.layout = ({ sheetTab, tableMapping }: Props) => ({
    breadcrumbs: [
        { title: 'Spreadsheets', href: index() },
        {
            title: sheetTab.spreadsheet.name,
            href: show(sheetTab.spreadsheet_id),
        },
        {
            title: tableMapping
                ? `${sheetTab.tab_name} → ${tableMapping.target_table}`
                : `${sheetTab.tab_name} → new table`,
            href: tableMapping ? edit(tableMapping) : create(sheetTab),
        },
    ],
});
