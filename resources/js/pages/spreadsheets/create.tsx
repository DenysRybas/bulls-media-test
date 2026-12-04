import { Head } from '@inertiajs/react';
import { store } from '@/actions/App/Http/Controllers/SpreadsheetController';
import Heading from '@/components/heading';
import SpreadsheetForm from '@/components/spreadsheet-form';
import { create, index } from '@/routes/spreadsheets';

export default function CreateSpreadsheet() {
    return (
        <>
            <Head title="Add spreadsheet" />

            <div className="p-4">
                <Heading
                    title="Add spreadsheet"
                    description="A Google spreadsheet to import from. Add its tabs on the next page."
                />

                <SpreadsheetForm
                    form={store.form()}
                    submitLabel="Add spreadsheet"
                />
            </div>
        </>
    );
}

CreateSpreadsheet.layout = {
    breadcrumbs: [
        { title: 'Spreadsheets', href: index() },
        { title: 'Add', href: create() },
    ],
};
