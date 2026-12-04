import { Form } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Spreadsheet } from '@/types';
import type { RouteFormDefinition } from '@/wayfinder';

/**
 * Create and edit form for a spreadsheet.
 */
export default function SpreadsheetForm({
    form,
    spreadsheet,
    submitLabel,
}: {
    form: RouteFormDefinition<'post'>;
    spreadsheet?: Spreadsheet;
    submitLabel: string;
}) {
    return (
        <Form {...form} className="max-w-xl space-y-6">
            {({ processing, errors }) => (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor="name">Name</Label>
                        <Input
                            id="name"
                            name="name"
                            defaultValue={spreadsheet?.name}
                            required
                            placeholder="Kyiv Store"
                        />
                        <InputError message={errors.name} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="google_spreadsheet_id">
                            Google spreadsheet ID
                        </Label>
                        <Input
                            id="google_spreadsheet_id"
                            name="google_spreadsheet_id"
                            defaultValue={spreadsheet?.google_spreadsheet_id}
                            required
                            className="font-mono"
                            placeholder="1nh480FGtk2tHCjNRJfGZuxyOAHJRa8WbKalzPewojAs"
                        />
                        <p className="text-sm text-muted-foreground">
                            The part of the sheet URL between <code>/d/</code>{' '}
                            and <code>/edit</code>. Share the sheet with the
                            service account email as Viewer.
                        </p>
                        <InputError message={errors.google_spreadsheet_id} />
                    </div>

                    <div className="flex items-center gap-3">
                        <Checkbox
                            id="is_active"
                            name="is_active"
                            value="1"
                            defaultChecked={spreadsheet?.is_active ?? true}
                        />
                        <Label htmlFor="is_active">
                            Active (included in the daily import)
                        </Label>
                    </div>

                    <Button type="submit" disabled={processing}>
                        {submitLabel}
                    </Button>
                </>
            )}
        </Form>
    );
}
