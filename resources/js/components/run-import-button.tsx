import { Form } from '@inertiajs/react';
import { Play } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import type { RouteFormDefinition } from '@/wayfinder';

/**
 * "Run now": asks for confirmation, then queues an import and shows a toast; the result appears in the import runs.
 * Confirmation matters because append-mode tables get every sheet row inserted again on each run.
 */
export default function RunImportButton({
    form,
    title,
    label = 'Run now',
}: {
    form: RouteFormDefinition<'post'>;
    title: string;
    label?: string;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline" size="sm">
                    <Play />
                    {label}
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>{title}</DialogTitle>
                <DialogDescription>
                    The import runs in the background and shows up in Import
                    runs when it finishes. Tables in upsert mode are updated in
                    place, but tables in append mode get all sheet rows inserted
                    again, which duplicates data that was already imported.
                </DialogDescription>

                <Form
                    {...form}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                >
                    {({ processing }) => (
                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button variant="secondary" type="button">
                                    Cancel
                                </Button>
                            </DialogClose>
                            <Button type="submit" disabled={processing}>
                                <Play />
                                {label}
                            </Button>
                        </DialogFooter>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
