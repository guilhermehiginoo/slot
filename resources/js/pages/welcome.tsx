import { Head, Link, usePage } from '@inertiajs/react';
import AppLogo from '@/components/app-logo';
import { Button } from '@/components/ui/button';
import { dashboard, login, register } from '@/routes';

export default function Welcome() {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Boas-vindas" />
            <main className="flex min-h-svh items-center justify-center bg-background px-4 py-10 text-foreground">
                <div className="w-full max-w-lg space-y-8">
                    <div className="flex items-center gap-3">
                        <AppLogo />
                    </div>
                    <div className="space-y-3">
                        <h1 className="text-3xl font-bold tracking-tight">
                            Agende sua monitoria
                        </h1>
                        <p className="text-muted-foreground">
                            Encontre disciplinas, consulte horários e agende um
                            atendimento com os monitores do IMD/UFRN.
                        </p>
                    </div>
                    <nav
                        aria-label="Acesso ao sistema"
                        className="flex flex-col gap-3 sm:flex-row"
                    >
                        {auth.user ? (
                            <Button asChild className="min-h-11">
                                <Link href={dashboard()}>
                                    Acessar o sistema
                                </Link>
                            </Button>
                        ) : (
                            <>
                                <Button asChild className="min-h-11">
                                    <Link href={login()}>Entrar</Link>
                                </Button>
                                <Button
                                    asChild
                                    variant="outline"
                                    className="min-h-11"
                                >
                                    <Link href={register()}>Criar conta</Link>
                                </Button>
                            </>
                        )}
                    </nav>
                </div>
            </main>
        </>
    );
}
