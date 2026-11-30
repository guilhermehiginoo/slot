import { Head, Link } from '@inertiajs/react';
import BookingController from '@/actions/App/Http/Controllers/BookingController';
import CourseController from '@/actions/App/Http/Controllers/CourseController';
import { BookingList } from '@/components/bookings/booking-list';
import { EmptyState } from '@/components/empty-state';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import type { Paginated, StudentBooking } from '@/types';

type Props = {
    bookings: Paginated<StudentBooking>;
};

export default function BookingsIndex({ bookings }: Props) {
    return (
        <>
            <Head title="Meus agendamentos" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:px-11">
                <header className="space-y-1">
                    <h1 className="text-3xl font-bold tracking-tight">
                        Meus agendamentos
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Acompanhe os atendimentos que você agendou com os
                        monitores.
                    </p>
                </header>

                {bookings.total > 0 ? (
                    <div className="flex flex-col gap-4">
                        <BookingList bookings={bookings.data} />
                        <Pagination page={bookings} label="agendamentos" />
                    </div>
                ) : (
                    <EmptyState
                        title="Nenhum agendamento ainda"
                        description="Busque uma disciplina para encontrar horários de monitoria disponíveis."
                        action={
                            <Button asChild className="min-h-11">
                                <Link href={CourseController.index()}>
                                    Buscar disciplinas
                                </Link>
                            </Button>
                        }
                    />
                )}
            </div>
        </>
    );
}

BookingsIndex.layout = {
    breadcrumbs: [
        { title: 'Meus agendamentos', href: BookingController.index() },
    ],
};
