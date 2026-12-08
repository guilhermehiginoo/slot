import { useState } from 'react';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { formatMessageClock, formatMessageDay } from '@/lib/dates';

export function EditedLabel({ editedAt }: { editedAt: string }) {
    const [open, setOpen] = useState(false);
    const label = `Editada ${formatMessageDay(editedAt).toLowerCase()} às ${formatMessageClock(editedAt)}`;

    return (
        <Tooltip open={open} onOpenChange={setOpen}>
            <TooltipTrigger asChild>
                <button
                    type="button"
                    onClick={() => setOpen((current) => !current)}
                    aria-label={label}
                    className="rounded-sm underline-offset-2 hover:underline"
                >
                    (editada)
                </button>
            </TooltipTrigger>
            <TooltipContent>
                <time dateTime={editedAt}>{label}</time>
            </TooltipContent>
        </Tooltip>
    );
}
