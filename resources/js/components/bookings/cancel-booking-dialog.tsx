import { Form } from '@inertiajs/react';
import { useState } from 'react';
import BookingController from '@/actions/App/Http/Controllers/BookingController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';

export function CancelBookingDialog({ bookingId }: { bookingId: number }) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    className="min-h-11 whitespace-nowrap"
                >
                    Cancelar agendamento
                </Button>
            </DialogTrigger>
            <DialogContent className="bg-card">
                <DialogHeader>
                    <DialogTitle>Cancelar agendamento?</DialogTitle>
                    <DialogDescription>
                        A vaga ficará disponível para outro aluno.
                    </DialogDescription>
                </DialogHeader>
                <Form
                    {...BookingController.destroy.form(bookingId)}
                    errorBag={`cancelBooking${bookingId}`}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="flex flex-col gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <InputError message={errors.booking} role="alert" />
                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        className="min-h-11"
                                    >
                                        Voltar
                                    </Button>
                                </DialogClose>
                                <Button
                                    type="submit"
                                    variant="destructive"
                                    className="min-h-11"
                                    disabled={processing}
                                >
                                    Confirmar cancelamento
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
