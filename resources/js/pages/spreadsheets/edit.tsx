import { Head } from '@inertiajs/react';
import { update } from '@/actions/App/Http/Controllers/SpreadsheetController';
import Heading from '@/components/heading';
import SpreadsheetForm from '@/components/spreadsheet-form';
import { edit, index, show } from '@/routes/spreadsheets';
import type { Spreadsheet } from '@/types';

type Props = {
    spreadsheet: Spreadsheet;
};

export default function EditSpreadsheet({ spreadsheet }: Props) {
    return (
        <>
            <Head title={`Edit ${spreadsheet.name}`} />

            <div className="p-4">
                <Heading title="Edit spreadsheet" />

                <SpreadsheetForm
                    form={update.form(spreadsheet)}
                    spreadsheet={spreadsheet}
                    submitLabel="Save"
                />
            </div>
        </>
    );
}

EditSpreadsheet.layout = ({ spreadsheet }: Props) => ({
    breadcrumbs: [
        { title: 'Spreadsheets', href: index() },
        { title: spreadsheet.name, href: show(spreadsheet) },
        { title: 'Edit', href: edit(spreadsheet) },
    ],
});
