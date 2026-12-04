import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type { ImportStatus } from '@/types';

const styles: Record<ImportStatus, string> = {
    pending:
        'bg-neutral-100 text-neutral-700 dark:bg-neutral-800 dark:text-neutral-300',
    running: 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
    succeeded:
        'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
    failed: 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
};

export default function ImportStatusBadge({
    status,
}: {
    status: ImportStatus;
}) {
    return (
        <Badge className={cn('border-transparent capitalize', styles[status])}>
            {status}
        </Badge>
    );
}
