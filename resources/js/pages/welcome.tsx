import { Head, Link, usePage } from '@inertiajs/react';
import {
    CalendarCheck,
    CalendarClock,
    GraduationCap,
    MapPin,
    MessageCircle,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { Button } from '@/components/ui/button';
import { dashboard, login, register } from '@/routes';

const roles: { icon: LucideIcon; title: string; description: string }[] = [
    {
        icon: CalendarCheck,
        title: 'Para alunos',
        description:
            'Busque a disciplina, veja os horários livres dos monitores e agende em poucos cliques.',
    },
    {
        icon: CalendarClock,
        title: 'Para monitores',
        description:
            'Publique horários, reserve uma sala do IMD e registre a presença de quem foi atendido.',
    },
    {
        icon: GraduationCap,
        title: 'Para professores',
        description:
            'Convide monitores, aprove pedidos e acompanhe as avaliações de cada turma.',
    },
];

export default function Welcome() {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Boas-vindas" />
            <div className="flex min-h-svh flex-col bg-background text-foreground">
                <header className="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-4 py-4 md:px-8">
                    <AppLogo />
                    {!auth.user && (
                        <Button asChild variant="ghost" className="min-h-11">
                            <Link href={login()}>Entrar</Link>
                        </Button>
                    )}
                </header>

                <main className="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-16 px-4 pt-8 pb-16 md:px-8 md:pt-16">
                    <section className="grid items-center gap-10 lg:grid-cols-[1.1fr_1fr]">
                        <div className="space-y-6">
                            <p className="inline-flex rounded-full border bg-card px-3 py-1 text-xs font-medium text-muted-foreground">
                                Monitorias do IMD/UFRN
                            </p>
                            <h1 className="text-4xl font-bold tracking-tight text-balance md:text-5xl">
                                Agende sua monitoria sem troca de mensagens
                                perdidas
                            </h1>
                            <p className="max-w-xl text-lg text-pretty text-muted-foreground">
                                Encontre a disciplina, escolha um horário livre
                                e converse com o monitor no próprio Slot.
                            </p>
                            <nav
                                aria-label="Acesso ao sistema"
                                className="flex flex-col gap-3 sm:flex-row"
                            >
                                {auth.user ? (
                                    <Button
                                        asChild
                                        size="lg"
                                        className="min-h-12"
                                    >
                                        <Link href={dashboard()}>
                                            Acessar o sistema
                                        </Link>
                                    </Button>
                                ) : (
                                    <>
                                        <Button
                                            asChild
                                            size="lg"
                                            className="min-h-12"
                                        >
                                            <Link href={register()}>
                                                Criar conta grátis
                                            </Link>
                                        </Button>
                                        <Button
                                            asChild
                                            size="lg"
                                            variant="outline"
                                            className="min-h-12"
                                        >
                                            <Link href={login()}>
                                                Já tenho conta
                                            </Link>
                                        </Button>
                                    </>
                                )}
                            </nav>
                        </div>

                        <SlotPreview />
                    </section>

                    <section
                        aria-labelledby="roles-title"
                        className="space-y-6"
                    >
                        <h2
                            id="roles-title"
                            className="text-2xl font-semibold tracking-tight"
                        >
                            Um lugar para quem estuda, ajuda e ensina
                        </h2>
                        <ul className="grid gap-4 md:grid-cols-3">
                            {roles.map(({ icon: Icon, title, description }) => (
                                <li
                                    key={title}
                                    className="rounded-xl border bg-card p-5"
                                >
                                    <span className="mb-4 inline-flex size-10 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                        <Icon className="size-5" aria-hidden />
                                    </span>
                                    <h3 className="font-semibold">{title}</h3>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        {description}
                                    </p>
                                </li>
                            ))}
                        </ul>
                    </section>
                </main>

                <footer className="border-t">
                    <p className="mx-auto max-w-6xl px-4 py-6 text-sm text-muted-foreground md:px-8">
                        Projeto da disciplina de Gestão de Projetos e
                        Metodologias Ágeis · IMD/UFRN
                    </p>
                </footer>
            </div>
        </>
    );
}

function SlotPreview() {
    return (
        <div aria-hidden className="relative mx-auto w-full max-w-md">
            <div className="absolute -inset-6 -z-10 rounded-[2rem] bg-gradient-to-br from-primary/15 via-transparent to-cyan-400/15 blur-2xl" />
            <div className="space-y-3 rounded-2xl border bg-card p-5 shadow-lg">
                <div className="flex items-start justify-between gap-3">
                    <div>
                        <p className="text-xs font-medium text-primary">
                            IMD0030 · Turma T02
                        </p>
                        <p className="font-semibold">
                            Linguagem de Programação I
                        </p>
                    </div>
                    <span className="shrink-0 rounded-full bg-emerald-500/10 px-2 py-0.5 text-xs font-medium whitespace-nowrap text-emerald-700 dark:text-emerald-400">
                        3 vagas
                    </span>
                </div>
                <ul className="space-y-2 text-sm text-muted-foreground">
                    <li className="flex items-center gap-2">
                        <CalendarClock className="size-4" />
                        seg., 14/12 · 14:00–16:00
                    </li>
                    <li className="flex items-center gap-2">
                        <MapPin className="size-4" />
                        CIVT A204
                    </li>
                    <li className="flex items-center gap-2">
                        <Users className="size-4" />
                        Monitora: Marina Santos
                    </li>
                </ul>
                <div className="rounded-lg bg-primary py-2.5 text-center text-sm font-medium text-primary-foreground">
                    Agendar
                </div>
            </div>
            <div className="mt-3 ml-auto flex w-4/5 items-start gap-3 rounded-2xl border bg-card p-4 shadow-md">
                <span className="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                    <MessageCircle className="size-4" />
                </span>
                <p className="text-sm">
                    Pode levar a lista 4, a gente revisa ponteiros juntos.
                </p>
            </div>
        </div>
    );
}
