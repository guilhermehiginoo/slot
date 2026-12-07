import { Form, Link } from '@inertiajs/react';
import CourseController from '@/actions/App/Http/Controllers/CourseController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { SlotPeriodFilters } from '@/types';

type Props = {
    courseCode: string;
    filters: SlotPeriodFilters;
};

export function SlotPeriodFilter({ courseCode, filters }: Props) {
    const filtered = filters.from !== null || filters.to !== null;

    return (
        <Form
            {...CourseController.show.form(courseCode)}
            options={{ preserveScroll: true, preserveState: true }}
            className="flex flex-col gap-3 md:flex-row md:items-start"
        >
            {({ errors, processing }) => (
                <>
                    <div className="grid gap-2 md:w-48">
                        <Label htmlFor="from">De</Label>
                        <Input
                            id="from"
                            name="from"
                            type="date"
                            defaultValue={filters.from ?? ''}
                            className="h-11 bg-card"
                            aria-invalid={Boolean(errors.from)}
                            aria-describedby={
                                errors.from ? 'from-error' : undefined
                            }
                        />
                        <InputError id="from-error" message={errors.from} />
                    </div>

                    <div className="grid gap-2 md:w-48">
                        <Label htmlFor="to">Até</Label>
                        <Input
                            id="to"
                            name="to"
                            type="date"
                            defaultValue={filters.to ?? ''}
                            className="h-11 bg-card"
                            aria-invalid={Boolean(errors.to)}
                            aria-describedby={
                                errors.to ? 'to-error' : undefined
                            }
                        />
                        <InputError id="to-error" message={errors.to} />
                    </div>

                    <div className="grid grid-cols-2 gap-2 md:mt-[22px] md:flex">
                        <Button
                            type="submit"
                            className="h-11"
                            disabled={processing}
                        >
                            Filtrar
                        </Button>
                        {filtered && (
                            <Button variant="outline" className="h-11" asChild>
                                <Link
                                    href={CourseController.show(courseCode)}
                                    preserveScroll
                                >
                                    Limpar
                                </Link>
                            </Button>
                        )}
                    </div>
                </>
            )}
        </Form>
    );
}
