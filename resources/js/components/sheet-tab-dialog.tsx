import { Form } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import {
    store,
    update,
} from '@/actions/App/Http/Controllers/SheetTabController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { SheetTab, Spreadsheet } from '@/types';

/**
 * Adds a tab to a spreadsheet, or edits one when `sheetTab` is given.
 */
export default function SheetTabDialog({
    spreadsheet,
    sheetTab,
    trigger,
}: {
    spreadsheet: Spreadsheet;
    sheetTab?: SheetTab;
    trigger: ReactNode;
}) {
    const [open, setOpen] = useState(false);
    const form = sheetTab ? update.form(sheetTab) : store.form(spreadsheet);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent>
                <DialogTitle>{sheetTab ? 'Edit tab' : 'Add tab'}</DialogTitle>
                <DialogDescription>
                    The tab name must match the sheet tab exactly.
                </DialogDescription>

                <Form
                    {...form}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="tab_name">Tab name</Label>
                                <Input
                                    id="tab_name"
                                    name="tab_name"
                                    defaultValue={sheetTab?.tab_name}
                                    required
                                    placeholder="Sales"
                                />
                                <InputError message={errors.tab_name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="header_row">Header row</Label>
                                <Input
                                    id="header_row"
                                    name="header_row"
                                    type="number"
                                    min={1}
                                    defaultValue={sheetTab?.header_row ?? 1}
                                    required
                                    className="w-32"
                                />
                                <p className="text-sm text-muted-foreground">
                                    The row with the column headers. Data starts
                                    on the next row.
                                </p>
                                <InputError message={errors.header_row} />
                            </div>

                            <div className="flex items-center gap-3">
                                <Checkbox
                                    id="tab_is_active"
                                    name="is_active"
                                    value="1"
                                    defaultChecked={sheetTab?.is_active ?? true}
                                />
                                <Label htmlFor="tab_is_active">Active</Label>
                            </div>

                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button variant="secondary" type="button">
                                        Cancel
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {sheetTab ? 'Save' : 'Add tab'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
