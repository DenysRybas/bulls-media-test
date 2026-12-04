import { Form } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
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
 * A delete button that asks for confirmation in a dialog before submitting.
 */
export default function ConfirmDeleteButton({
    form,
    title,
    description,
    label = 'Delete',
    iconOnly = false,
}: {
    form: RouteFormDefinition<'post'>;
    title: string;
    description: string;
    label?: string;
    iconOnly?: boolean;
}) {
    return (
        <Dialog>
            <DialogTrigger asChild>
                {iconOnly ? (
                    <Button variant="ghost" size="icon" aria-label={label}>
                        <Trash2 />
                    </Button>
                ) : (
                    <Button variant="destructive">
                        <Trash2 />
                        {label}
                    </Button>
                )}
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>{title}</DialogTitle>
                <DialogDescription>{description}</DialogDescription>

                <Form {...form} options={{ preserveScroll: true }}>
                    {({ processing }) => (
                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button variant="secondary" type="button">
                                    Cancel
                                </Button>
                            </DialogClose>
                            <Button
                                variant="destructive"
                                type="submit"
                                disabled={processing}
                            >
                                {label}
                            </Button>
                        </DialogFooter>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
