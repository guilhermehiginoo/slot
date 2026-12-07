import { useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import RoomImportController from '@/actions/App/Http/Controllers/Admin/RoomImportController';
import RoomImportPreviewController from '@/actions/App/Http/Controllers/Admin/RoomImportPreviewController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export function RoomImport() {
    const [previewed, setPreviewed] = useState(false);
    const [confirmChecked, setConfirmChecked] = useState(false);

    const { flash } = usePage();
    const importReport = flash.roomImport;

    const previewForm = useForm<{ csv: File | null }>({ csv: null });
    const confirmForm = useForm<{ csv: File | null; confirm: boolean }>({
        csv: null,
        confirm: false,
    });

    const handleFileChange = (file: File | null) => {
        setPreviewed(false);
        setConfirmChecked(false);
        previewForm.setData('csv', file);
        confirmForm.setData({ csv: file, confirm: false });
    };

    const handlePreview = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        previewForm.submit(RoomImportPreviewController.store(), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => setPreviewed(true),
        });
    };

    const handleConfirm = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        confirmForm.submit(RoomImportController.store(), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                setPreviewed(false);
                setConfirmChecked(false);
            },
        });
    };

    return (
        <div className="flex flex-col gap-4 rounded-xl border bg-card p-4">
            <form onSubmit={handlePreview} className="grid gap-3">
                <Label htmlFor="csv-preview">Importar levantamento (CSV)</Label>
                <div className="flex flex-col gap-3 md:flex-row md:items-center">
                    <Input
                        id="csv-preview"
                        aria-invalid={Boolean(
                            previewForm.errors.csv ?? confirmForm.errors.csv,
                        )}
                        aria-describedby={
                            previewForm.errors.csv || confirmForm.errors.csv
                                ? 'csv-preview-error'
                                : undefined
                        }
                        name="csv"
                        type="file"
                        accept=".csv,text/csv"
                        onChange={(event) =>
                            handleFileChange(event.target.files?.[0] ?? null)
                        }
                        required
                        className="h-11 md:flex-1"
                    />
                    <Button
                        type="submit"
                        variant="outline"
                        className="h-11 md:w-auto"
                        disabled={
                            previewForm.processing ||
                            previewForm.data.csv === null
                        }
                    >
                        Validar CSV
                    </Button>
                </div>
                <InputError
                    id="csv-preview-error"
                    message={previewForm.errors.csv ?? confirmForm.errors.csv}
                />
            </form>

            {importReport && (
                <div className="flex flex-col gap-3 rounded-lg border bg-muted/30 p-3 text-sm">
                    <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        <div>
                            <span className="text-muted-foreground">
                                Novas:{' '}
                            </span>
                            <span className="font-semibold">
                                {importReport.created}
                            </span>
                        </div>
                        <div>
                            <span className="text-muted-foreground">
                                Atualizações:{' '}
                            </span>
                            <span className="font-semibold">
                                {importReport.updated}
                            </span>
                        </div>
                        <div>
                            <span className="text-muted-foreground">
                                Sem alteração:{' '}
                            </span>
                            <span className="font-semibold">
                                {importReport.ignored}
                            </span>
                        </div>
                        <div>
                            <span className="text-muted-foreground">
                                Inválidas:{' '}
                            </span>
                            <span className="font-semibold">
                                {importReport.invalid}
                            </span>
                        </div>
                    </div>

                    {importReport.errors.length > 0 && (
                        <ul className="space-y-1 text-destructive">
                            {importReport.errors.map((item, idx) => (
                                <li key={`${item.line}-${idx}`}>
                                    Linha {item.line}: {item.reason}
                                </li>
                            ))}
                        </ul>
                    )}

                    {previewed && importReport.preview && (
                        <form
                            onSubmit={handleConfirm}
                            className="flex flex-col gap-3 border-t pt-3"
                        >
                            {(importReport.valid ?? 0) === 0 ? (
                                <p className="text-muted-foreground">
                                    Nenhuma linha válida para importar.
                                </p>
                            ) : (
                                <>
                                    <div className="flex min-h-11 items-center gap-2">
                                        <Checkbox
                                            id="confirm-import"
                                            aria-invalid={Boolean(
                                                confirmForm.errors.confirm,
                                            )}
                                            aria-describedby={
                                                confirmForm.errors.confirm
                                                    ? 'confirm-import-error'
                                                    : undefined
                                            }
                                            checked={confirmChecked}
                                            onCheckedChange={(checked) => {
                                                const next = checked === true;
                                                setConfirmChecked(next);
                                                confirmForm.setData(
                                                    'confirm',
                                                    next,
                                                );
                                            }}
                                        />
                                        <Label htmlFor="confirm-import">
                                            Confirmo a importação das linhas
                                            válidas
                                            {importReport.invalid > 0
                                                ? ' (linhas inválidas serão ignoradas)'
                                                : ''}
                                        </Label>
                                    </div>
                                    <InputError
                                        id="confirm-import-error"
                                        message={confirmForm.errors.confirm}
                                    />
                                    <Button
                                        type="submit"
                                        className="h-11 md:w-fit"
                                        disabled={
                                            !confirmChecked ||
                                            confirmForm.processing
                                        }
                                    >
                                        Confirmar importação
                                    </Button>
                                </>
                            )}
                        </form>
                    )}
                </div>
            )}
        </div>
    );
}
