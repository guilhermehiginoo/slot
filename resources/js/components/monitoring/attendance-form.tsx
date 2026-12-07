import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import AttendanceController from '@/actions/App/Http/Controllers/Monitoring/AttendanceController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { formatSlotPeriod } from '@/lib/dates';
import type { MonitorAttendance } from '@/types';

type AttendanceMark = 'pending' | 'attended' | 'no_show';

export function AttendanceForm({
    appointment,
}: {
    appointment: MonitorAttendance;
}) {
    const form = useForm<{ status: AttendanceMark }>({
        status:
            appointment.status === 'confirmed' ? 'pending' : appointment.status,
    });
    const selectId = `attendance-${appointment.id}`;

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.submit(AttendanceController.update(appointment.id), {
            preserveScroll: true,
            onSuccess: () => form.setDefaults(),
        });
    };

    return (
        <form onSubmit={submit} className="space-y-2">
            <Label htmlFor={selectId}>
                Presença
                <span className="sr-only">
                    {' '}
                    de {appointment.student.name} em{' '}
                    {formatSlotPeriod(
                        appointment.slot.starts_at,
                        appointment.slot.ends_at,
                    )}
                </span>
            </Label>
            <div className="flex flex-col gap-2 sm:flex-row">
                <Select
                    value={form.data.status}
                    onValueChange={(value) => {
                        if (value === 'attended' || value === 'no_show') {
                            form.setData('status', value);
                        }
                    }}
                    disabled={form.processing}
                >
                    <SelectTrigger
                        id={selectId}
                        className="min-h-11 w-full sm:w-48"
                        aria-invalid={Boolean(form.errors.status)}
                        aria-describedby={
                            form.errors.status ? `${selectId}-error` : undefined
                        }
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="pending" disabled>
                            Pendente
                        </SelectItem>
                        <SelectItem value="attended">Atendido</SelectItem>
                        <SelectItem value="no_show">Faltou</SelectItem>
                    </SelectContent>
                </Select>
                <Button
                    type="submit"
                    className="min-h-11"
                    disabled={
                        form.processing ||
                        !form.isDirty ||
                        form.data.status === 'pending'
                    }
                >
                    {form.processing ? 'Salvando...' : 'Salvar'}
                </Button>
            </div>
            <InputError id={`${selectId}-error`} message={form.errors.status} />
        </form>
    );
}
