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
import { roleLabels } from '@/lib/roles';
import type { MonitorAppointment } from '@/types';

export function StudentProfileDialog({
    student,
}: {
    student: MonitorAppointment['student'];
}) {
    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button
                    variant="outline"
                    className="min-h-11"
                    aria-label={`Ver perfil de ${student.name}`}
                >
                    Ver perfil
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-sm [&>button]:top-2 [&>button]:right-2 [&>button]:flex [&>button]:min-h-11 [&>button]:min-w-11 [&>button]:items-center [&>button]:justify-center">
                <DialogHeader>
                    <DialogTitle>Perfil do aluno</DialogTitle>
                    <DialogDescription>
                        Participante deste atendimento.
                    </DialogDescription>
                </DialogHeader>
                <dl className="min-w-0 space-y-4 text-sm">
                    <div>
                        <dt className="text-muted-foreground">Nome</dt>
                        <dd className="mt-1 font-semibold wrap-anywhere">
                            {student.name}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Papel</dt>
                        <dd className="mt-1">{roleLabels[student.role]}</dd>
                    </div>
                </dl>
                <DialogFooter>
                    <DialogClose asChild>
                        <Button variant="outline" className="min-h-11">
                            Fechar
                        </Button>
                    </DialogClose>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
