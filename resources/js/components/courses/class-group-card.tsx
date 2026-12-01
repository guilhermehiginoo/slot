import { ApplyForMonitoringDialog } from '@/components/courses/apply-for-monitoring-dialog';
import { Badge } from '@/components/ui/badge';
import { applicationStatusLabels } from '@/lib/application-status';
import type { CourseClassGroup } from '@/types';

export function ClassGroupCard({
    classGroup,
}: {
    classGroup: CourseClassGroup;
}) {
    const { application, is_monitor: isMonitor } = classGroup;
    const pending = !isMonitor && application?.status === 'pending';
    const rejected = !isMonitor && application?.status === 'rejected';
    const hasFooter = isMonitor || pending || rejected || classGroup.can_apply;

    return (
        <article className="flex flex-col gap-3 rounded-xl border bg-card p-4">
            <header className="flex items-center justify-between gap-2">
                <h3 className="text-lg font-semibold">{classGroup.number}</h3>
                <span className="rounded-md bg-muted px-2 py-0.5 text-sm text-muted-foreground">
                    {classGroup.schedule}
                </span>
            </header>
            <dl className="grid gap-2 text-sm">
                <div>
                    <dt className="text-muted-foreground">Professores</dt>
                    <dd>{classGroup.professors.join(', ')}</dd>
                </div>
                <div>
                    <dt className="text-muted-foreground">Monitores</dt>
                    <dd>
                        {classGroup.monitors.length > 0
                            ? classGroup.monitors.join(', ')
                            : 'Sem monitores'}
                    </dd>
                </div>
            </dl>

            {hasFooter && (
                <footer className="mt-auto flex flex-col gap-3 border-t pt-3 text-sm">
                    {isMonitor && (
                        <p className="flex flex-wrap items-center gap-2">
                            {application?.status === 'approved' && (
                                <Badge variant="secondary">
                                    {applicationStatusLabels.approved}
                                </Badge>
                            )}
                            Você é monitor desta turma.
                        </p>
                    )}

                    {pending && (
                        <p className="flex flex-wrap items-center gap-2">
                            <Badge variant="secondary">
                                {applicationStatusLabels.pending}
                            </Badge>
                            Sua solicitação está com os professores da turma.
                        </p>
                    )}

                    {rejected && (
                        <div className="flex flex-col gap-1">
                            <Badge variant="secondary">
                                {applicationStatusLabels.rejected}
                            </Badge>
                            <p className="whitespace-pre-line text-muted-foreground">
                                Motivo: {application.rejection_reason}
                            </p>
                        </div>
                    )}

                    {classGroup.can_apply && (
                        <ApplyForMonitoringDialog
                            classGroupId={classGroup.id}
                            classGroupNumber={classGroup.number}
                        />
                    )}
                </footer>
            )}
        </article>
    );
}
