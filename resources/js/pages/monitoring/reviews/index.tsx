import { Head } from '@inertiajs/react';
import MonitorReviewController from '@/actions/App/Http/Controllers/Monitoring/MonitorReviewController';

type Summary = {
    id: number;
    course: { name: string; code: string };
    number: string;
    semester: string;
    average: number | null;
    comments: string[];
};

const gradeFormat = new Intl.NumberFormat('pt-BR', {
    minimumFractionDigits: 1,
    maximumFractionDigits: 1,
});

export default function MonitorReviews({
    summaries,
}: {
    summaries: Summary[];
}) {
    return (
        <>
            <Head title="Minhas avaliações" />
            <div className="flex min-w-0 flex-col gap-6 p-4 md:px-11">
                <header className="space-y-1">
                    <h1 className="text-3xl font-bold tracking-tight">
                        Minhas avaliações
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Avaliações do mês atual e dos dois meses anteriores.
                    </p>
                </header>
                <div className="grid gap-4">
                    {summaries.map(
                        ({
                            id,
                            course,
                            number,
                            semester,
                            average,
                            comments,
                        }) => (
                            <section
                                key={id}
                                className="min-w-0 space-y-4 rounded-xl border bg-card p-4 sm:p-6"
                            >
                                <header>
                                    <h2 className="text-lg font-semibold wrap-anywhere">
                                        {course.name}
                                    </h2>
                                    <p className="text-sm text-muted-foreground">
                                        {course.code} · {number} · {semester}
                                    </p>
                                </header>
                                {average === null ? (
                                    <p className="text-sm text-muted-foreground">
                                        Ainda não há avaliações suficientes para
                                        exibir
                                    </p>
                                ) : (
                                    <>
                                        <p className="text-sm">
                                            Nota média{' '}
                                            <strong className="ml-1 text-xl">
                                                {gradeFormat.format(average)}
                                            </strong>{' '}
                                            / 5
                                        </p>
                                        {comments.length > 0 && (
                                            <div className="space-y-2">
                                                <h3 className="text-sm font-semibold">
                                                    Comentários
                                                </h3>
                                                <ul className="divide-y rounded-lg border">
                                                    {comments.map(
                                                        (comment, index) => (
                                                            <li
                                                                key={index}
                                                                className="px-3 py-2 text-sm wrap-anywhere whitespace-pre-wrap"
                                                            >
                                                                {comment}
                                                            </li>
                                                        ),
                                                    )}
                                                </ul>
                                            </div>
                                        )}
                                    </>
                                )}
                            </section>
                        ),
                    )}
                </div>
            </div>
        </>
    );
}

MonitorReviews.layout = {
    breadcrumbs: [
        { title: 'Minhas avaliações', href: MonitorReviewController.index() },
    ],
};
